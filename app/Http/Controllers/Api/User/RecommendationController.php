<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Services\GeminiEmbeddingService;
use GeminiAPI\Client as GeminiClient;
use GeminiAPI\Resources\Parts\TextPart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class RecommendationController extends Controller
{
    public function recommend(Request $request, GeminiEmbeddingService $embeddingService)
    {
        $validated = $request->validate([
            'query'   => 'required|string|min:2|max:500',
            'limit'   => 'nullable|integer|min:1|max:20',
            'filters' => 'nullable|array',
        ]);

        $rawQuery = trim($validated['query']);
        $limit = (int) ($validated['limit'] ?? config('baflorist.recommendation.top_n', 6));

        try {
            $client = $this->makeGeminiClient();

            // 1. Phân tích yêu cầu ngôn ngữ tự nhiên -> JSON tiêu chí
            $analyzed = $client
                ? $this->analyzeQuery($client, $rawQuery, $validated['filters'] ?? [])
                : $this->fallbackCriteria($rawQuery, $validated['filters'] ?? []);

            $normalized = $this->normalizeCriteria($rawQuery, $analyzed);

            // 2. Tạo query embedding (768 chiều) & chuyển sang literal pgvector qua Service dùng chung
            $queryVectorLiteral = $this->buildQueryVectorLiteral($embeddingService, $normalized['embedding_text']);

            // 3. Hybrid Search & xếp hạng Top-N trực tiếp trên PostgreSQL + pgvector
            $ranked = $this->searchAndRankWithPgVector($normalized, $queryVectorLiteral, $limit);

            return response()->json([
                'success'  => true,
                'query'    => $rawQuery,
                'criteria' => [
                    'occasion'       => $normalized['occasion'],
                    'style'          => $normalized['style'],
                    'primary_flower' => $normalized['primary_flower'],
                    'max_price'      => $normalized['max_price'],
                ],
                'data'     => $ranked->values(),
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Recommendation error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? $e->getMessage()
                    : 'Không thể xử lý gợi ý sản phẩm lúc này.',
            ], 500);
        }
    }

    private function makeGeminiClient(): ?GeminiClient
    {
        $apiKey = (string) (config('services.gemini.api_key') ?? env('GEMINI_API_KEY') ?? '');
        if ($apiKey === '') {
            Log::warning('Thiếu GEMINI_API_KEY, dùng bộ phân tích từ khóa dự phòng.');
            return null;
        }

        return new GeminiClient($apiKey);
    }

    private function buildQueryVectorLiteral(GeminiEmbeddingService $embeddingService, string $text): ?string
    {
        if (trim($text) === '') {
            return null;
        }

        try {
            $values = $embeddingService->embedText($text);
            return $embeddingService->toVectorLiteral($values);
        } catch (\Throwable $e) {
            Log::warning('Gemini query embedding fallback: ' . $e->getMessage());
            return null;
        }
    }

    private function searchAndRankWithPgVector(array $normalized, ?string $queryVectorLiteral, int $limit)
    {
        $hasSalePrice = Schema::hasColumn('products', 'sale_price');
        $hasFeatured = Schema::hasColumn('products', 'is_featured');
        $hasEmbedding = Schema::hasColumn('products', 'embedding');

        $effectivePriceExpr = $hasSalePrice ? 'COALESCE(p.sale_price, p.price)' : 'p.price';
        $featuredSelect = $hasFeatured ? 'COALESCE(p.is_featured, FALSE) AS is_featured' : 'FALSE AS is_featured';
        $salePriceSelect = $hasSalePrice ? 'p.sale_price' : 'NULL AS sale_price';

        $rawQuery = $normalized['raw_query'] ?? '';
        $preferCheapest = $this->hasCheapestIntent($rawQuery);
        $preferExpensive = $this->hasExpensiveIntent($rawQuery);
        $funeralOnly = $this->isFuneralContext($rawQuery, $normalized['occasion'] ?? null);
        $strictMaxPrice = !empty($normalized['max_price']) && $this->hasStrictMaxPriceIntent($rawQuery);

        $selectBindings = [];
        $whereClauses = [
            'p.is_active = TRUE',
            'p.stock_quantity > 0',
        ];
        $whereBindings = [];
        $scoreTerms = [];

        if ($funeralOnly) {
            $whereClauses[] = "(
                COALESCE(p.occasion, '') ILIKE '%chia buồn%'
                OR COALESCE(p.occasion, '') ILIKE '%tang lễ%'
                OR COALESCE(c.name, '') ILIKE '%chia buồn%'
                OR COALESCE(c.name, '') ILIKE '%tang lễ%'
                OR p.name ILIKE '%chia buồn%'
                OR p.name ILIKE '%viếng%'
            )";
        } else {
            $whereClauses[] = "(
                (p.occasion IS NULL OR (p.occasion NOT ILIKE '%chia buồn%' AND p.occasion NOT ILIKE '%tang lễ%'))
                AND (c.name IS NULL OR (c.name NOT ILIKE '%chia buồn%' AND c.name NOT ILIKE '%tang lễ%'))
            )";
        }

        // Lọc ngưỡng ngân sách: siết cứng nếu có từ khóa trần giá rõ ràng ("trở xuống", "dưới"...),
        // ngược lại dùng ngưỡng mềm 1.15x cho các câu ước lượng chung chung.
        if (!empty($normalized['max_price'])) {
            $priceCeiling = $strictMaxPrice
                ? (float) $normalized['max_price']
                : ((float) $normalized['max_price']) * 1.15;

            $whereClauses[] = "{$effectivePriceExpr} <= ?";
            $whereBindings[] = $priceCeiling;
        }

        // Lọc cứng theo kiểu dáng nếu người dùng đã chỉ định rõ (vd: "bó hoa", "hộp hoa", "kệ hoa"...)
        // Chỉ bỏ qua lọc cứng khi số sản phẩm khớp style = 0 để tránh trả về rỗng.
        $styleFilter = $this->normalizeStyleFilter($normalized['style'] ?? null);
        if ($styleFilter !== null) {
            $matchedStyleCount = $this->countProductsByStyle(
                $styleFilter,
                $whereClauses,
                $whereBindings
            );

            if ($matchedStyleCount >= 1) {
                $whereClauses[] = "(COALESCE(p.style, '') ILIKE ? OR p.name ILIKE ?)";
                $whereBindings[] = '%' . $styleFilter . '%';
                $whereBindings[] = '%' . $styleFilter . '%';
            }
        }

        // 1. Vector similarity từ PostgreSQL pgvector (<=>)
        if ($hasEmbedding && $queryVectorLiteral !== null) {
            $simWeight = ($preferCheapest || $preferExpensive) ? 0.25 : 0.65;
            $vectorExpr = "CASE WHEN p.embedding IS NOT NULL THEN GREATEST(0, 1 - (p.embedding <=> ?::vector)) ELSE 0 END";
            $scoreTerms[] = "({$simWeight} * ({$vectorExpr}))";
            $selectBindings[] = $queryVectorLiteral;
        } else {
            $scoreTerms[] = '0';
        }

        // 2. Metadata & từ khóa (ILIKE)
        if (!empty($normalized['occasion'])) {
            $scoreTerms[] = "CASE WHEN COALESCE(p.occasion, '') ILIKE ? THEN 0.15 ELSE 0 END";
            $selectBindings[] = '%' . $normalized['occasion'] . '%';
        }
        if (!empty($normalized['style'])) {
            $scoreTerms[] = "CASE WHEN COALESCE(p.style, '') ILIKE ? OR p.name ILIKE ? THEN 0.20 ELSE 0 END";
            $selectBindings[] = '%' . $normalized['style'] . '%';
            $selectBindings[] = '%' . $normalized['style'] . '%';
        }
        if (!empty($normalized['primary_flower'])) {
            $scoreTerms[] = "CASE WHEN COALESCE(p.primary_flower, '') ILIKE ? OR p.name ILIKE ? THEN 0.15 ELSE 0 END";
            $selectBindings[] = '%' . $normalized['primary_flower'] . '%';
            $selectBindings[] = '%' . $normalized['primary_flower'] . '%';
        }

        foreach ($normalized['keywords'] as $kw) {
            $like = '%' . $kw . '%';
            $scoreTerms[] = "(
                CASE WHEN p.name ILIKE ? THEN 0.06 ELSE 0 END +
                CASE WHEN COALESCE(p.details, '') ILIKE ? THEN 0.04 ELSE 0 END +
                CASE WHEN COALESCE(c.name, '') ILIKE ? THEN 0.04 ELSE 0 END
            )";
            array_push($selectBindings, $like, $like, $like);
        }

        if ($hasFeatured) {
            $scoreTerms[] = 'CASE WHEN COALESCE(p.is_featured, FALSE) = TRUE THEN 0.05 ELSE 0 END';
        }

        if (!empty($normalized['max_price'])) {
            $penalty = $strictMaxPrice ? -0.25 : -0.05;
            $scoreTerms[] = "CASE WHEN {$effectivePriceExpr} <= ? THEN 0.20 ELSE {$penalty} END";
            $selectBindings[] = (float) $normalized['max_price'];
        }

        $scoreSql = implode(' + ', $scoreTerms);
        $whereSql = implode(' AND ', $whereClauses);

        if ($preferExpensive) {
            $orderSql = "effective_price DESC, hybrid_score DESC, p.id DESC";
        } elseif ($preferCheapest) {
            $orderSql = "effective_price ASC, hybrid_score DESC, p.id DESC";
        } else {
            $orderSql = "hybrid_score DESC, effective_price DESC, p.id DESC";
        }

        $sql = <<<SQL
            SELECT
                p.id,
                p.name,
                p.image,
                p.price,
                {$salePriceSelect},
                {$effectivePriceExpr} AS effective_price,
                c.name AS category_name,
                p.style,
                p.primary_flower,
                p.occasion,
                p.stock_quantity,
                {$featuredSelect},
                ROUND(({$scoreSql})::numeric, 4) AS hybrid_score
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE {$whereSql}
            ORDER BY {$orderSql}
            LIMIT ?
        SQL;

        $rows = DB::select($sql, array_merge($selectBindings, $whereBindings, [$limit]));

        return collect($rows)->map(function ($row) {
            $price = (float) $row->price;
            $salePrice = $row->sale_price !== null ? (float) $row->sale_price : null;
            $effectivePrice = $row->effective_price !== null ? (float) $row->effective_price : $price;

            return [
                'id'              => (int) $row->id,
                'name'            => $row->name,
                'image'           => $row->image,
                'price'           => $price,
                'sale_price'      => $salePrice,
                'effective_price' => $effectivePrice,
                'category_name'   => $row->category_name,
                'style'           => $row->style,
                'primary_flower'  => $row->primary_flower,
                'occasion'        => $row->occasion,
                'stock_quantity'  => (int) $row->stock_quantity,
                'score'           => (float) $row->hybrid_score,
            ];
        });
    }

    private function normalizeStyleFilter(?string $style): ?string
    {
        if ($style === null || trim($style) === '') {
            return null;
        }

        $lower = mb_strtolower(trim($style));
        $map = [
            'bó hoa'   => 'Bó hoa',
            'bó'       => 'Bó hoa',
            'đóa hoa'  => 'Bó hoa',
            'hộp hoa'  => 'Hộp hoa',
            'box hoa'  => 'Hộp hoa',
            'hộp mica' => 'Hộp hoa',
            'kệ hoa'   => 'Kệ hoa',
            'lẵng hoa' => 'Lẵng hoa',
            'giỏ hoa'  => 'Giỏ hoa',
        ];

        return $map[$lower] ?? trim($style);
    }

    private function countProductsByStyle(
        string $styleFilter,
        array $baseWhereClauses,
        array $baseWhereBindings
    ): int {
        $clauses = $baseWhereClauses;
        $bindings = $baseWhereBindings;

        $clauses[] = "(COALESCE(p.style, '') ILIKE ? OR p.name ILIKE ?)";
        $bindings[] = '%' . $styleFilter . '%';
        $bindings[] = '%' . $styleFilter . '%';

        $whereSql = implode(' AND ', $clauses);

        $sql = <<<SQL
            SELECT COUNT(*) AS total
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE {$whereSql}
        SQL;

        $result = DB::selectOne($sql, $bindings);
        return (int) ($result->total ?? 0);
    }

    private function hasStrictMaxPriceIntent(string $query): bool
    {
        $lower = mb_strtolower($query);

        foreach ([
            'trở xuống',
            'tro xuong',
            'dưới',
            'duoi',
            'tối đa',
            'toi da',
            'không quá',
            'khong qua',
            'đổ lại',
            'do lai',
        ] as $term) {
            if (mb_strpos($lower, $term) !== false) {
                return true;
            }
        }

        return false;
    }

    private function hasCheapestIntent(string $query): bool
    {
        $lower = mb_strtolower($query);
        foreach ([
            'rẻ nhất',
            'giá rẻ',
            'giá tốt',
            'giá mềm',
            'ít tiền',
            'tiết kiệm',
            'bình dân',
            'vừa túi tiền',
            'hạt dẻ',
            'rẻ',
        ] as $term) {
            if (mb_strpos($lower, $term) !== false) {
                return true;
            }
        }

        return false;
    }

    private function hasExpensiveIntent(string $query): bool
    {
        $lower = mb_strtolower($query);
        foreach (['mắc nhất', 'đắt nhất', 'cao nhất', 'giá cao', 'đắt tiền', 'mắc tiền', 'cao cấp', 'sang chảnh', 'vip'] as $term) {
            if (mb_strpos($lower, $term) !== false) {
                return true;
            }
        }

        return false;
    }

    private function fallbackCriteria(string $query, array $extraFilters): array
    {
        $maxPrice = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(k|nghìn|ngan|tr|triệu)/iu', $query, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $unit = mb_strtolower($m[2]);
            $maxPrice = str_starts_with($unit, 'tr') ? (int) round($num * 1000000) : (int) round($num * 1000);
        }

        $lower = mb_strtolower($query);

        $occasion = null;
        if (mb_strpos($lower, 'chia buồn') !== false || mb_strpos($lower, 'tang lễ') !== false || mb_strpos($lower, 'viếng') !== false) {
            $occasion = 'Chia buồn';
        } elseif (mb_strpos($lower, 'người yêu') !== false || mb_strpos($lower, 'tỏ tình') !== false || mb_strpos($lower, 'kỷ niệm') !== false) {
            $occasion = 'Tặng người yêu';
        } elseif (mb_strpos($lower, 'sinh nhật') !== false) {
            $occasion = 'Sinh nhật';
        } elseif (mb_strpos($lower, 'tốt nghiệp') !== false) {
            $occasion = 'Tốt nghiệp';
        } elseif (mb_strpos($lower, 'khai trương') !== false) {
            $occasion = 'Khai trương';
        }

        $style = null;
        foreach (['bó hoa', 'bó', 'đóa hoa', 'kệ hoa', 'lẵng hoa', 'hộp hoa', 'giỏ hoa'] as $s) {
            if (preg_match('/(?:^|\s)' . preg_quote($s, '/') . '(?:\s|$)/u', $lower)) {
                $normalizedStyle = in_array($s, ['bó', 'đóa hoa'], true) ? 'bó hoa' : $s;
                $style = mb_convert_case($normalizedStyle, MB_CASE_TITLE, 'UTF-8');
                break;
            }
        }

        $primaryFlower = null;
        foreach (['hoa hồng', 'hồng', 'tulip', 'hướng dương', 'baby', 'cúc mẫu đơn', 'cúc', 'lan', 'ly'] as $f) {
            if (mb_strpos($lower, $f) !== false) {
                $primaryFlower = mb_convert_case(str_replace('hoa ', '', $f), MB_CASE_TITLE, 'UTF-8');
                break;
            }
        }

        $keywords = preg_split('/[\s,]+/u', $lower) ?: [];
        $keywords = array_values(array_filter($keywords, fn ($w) => mb_strlen($w) > 1));

        return array_merge([
            'occasion'       => $occasion,
            'style'          => $style,
            'primary_flower' => $primaryFlower,
            'max_price'      => $maxPrice,
            'keywords'       => $keywords,
        ], array_filter($extraFilters, fn ($v) => $v !== null && $v !== ''));
    }

    private function analyzeQuery(GeminiClient $client, string $query, array $extraFilters): array
    {
        $model = (string) (config('services.gemini.chat_model') ?? 'gemini-2.5-flash');
        $fallback = $this->fallbackCriteria($query, $extraFilters);

        $prompt = "Phân tích yêu cầu mua hoa sau thành JSON hợp lệ duy nhất (không markdown, không giải thích):\n"
            . "{\"occasion\": string|null, \"style\": string|null, \"primary_flower\": string|null, \"max_price\": number|null, \"keywords\": string[]}\n"
            . "Yêu cầu: \"{$query}\"";

        try {
            $response = $client->generativeModel($model)->generateContent(new TextPart($prompt));
            $text = method_exists($response, 'text') ? (string) $response->text() : '';
            $text = trim($text);
            $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);
            $decoded = json_decode($text, true);

            if (is_array($decoded)) {
                return [
                    'occasion'       => $decoded['occasion'] ?? $fallback['occasion'],
                    'style'          => $decoded['style'] ?? $fallback['style'],
                    'primary_flower' => $decoded['primary_flower'] ?? $fallback['primary_flower'],
                    'max_price'      => $decoded['max_price'] ?? $fallback['max_price'],
                    'keywords'       => !empty($decoded['keywords']) ? $decoded['keywords'] : $fallback['keywords'],
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Gemini analyzeQuery fallback: ' . $e->getMessage());
        }

        return $fallback;
    }

    private function normalizeCriteria(string $rawQuery, array $analyzed): array
    {
        $occasion = !empty($analyzed['occasion']) ? trim((string) $analyzed['occasion']) : null;
        $style = !empty($analyzed['style']) ? trim((string) $analyzed['style']) : null;
        $primaryFlower = !empty($analyzed['primary_flower']) ? trim((string) $analyzed['primary_flower']) : null;

        $maxPrice = (isset($analyzed['max_price']) && is_numeric($analyzed['max_price']) && (float) $analyzed['max_price'] > 0)
            ? (float) $analyzed['max_price']
            : null;

        $keywords = collect($analyzed['keywords'] ?? [])
            ->filter(fn ($k) => is_string($k) && mb_strlen(trim($k)) > 1)
            ->map(fn ($k) => mb_strtolower(trim($k)))
            ->unique()
            ->values()
            ->all();

        $embeddingText = implode(' | ', array_filter([
            $rawQuery,
            $occasion ? "Dịp: {$occasion}" : null,
            $style ? "Kiểu dáng: {$style}" : null,
            $primaryFlower ? "Hoa chính: {$primaryFlower}" : null,
            implode(', ', $keywords),
        ]));

        return [
            'raw_query'      => $rawQuery,
            'occasion'       => $occasion,
            'style'          => $style,
            'primary_flower' => $primaryFlower,
            'max_price'      => $maxPrice,
            'keywords'       => $keywords,
            'embedding_text' => $embeddingText,
        ];
    }

    private function isFuneralContext(string $rawQuery, ?string $occasion): bool
    {
        $text = mb_strtolower($rawQuery . ' ' . ($occasion ?? ''));
        return mb_strpos($text, 'chia buồn') !== false || mb_strpos($text, 'tang lễ') !== false || mb_strpos($text, 'viếng') !== false;
    }
}