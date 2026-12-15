<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Services\GeminiEmbeddingService;
use GeminiAPI\Client as GeminiClient;
use GeminiAPI\Enums\MimeType;
use GeminiAPI\Resources\Parts\ImagePart;
use GeminiAPI\Resources\Parts\TextPart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
            $ranked = $this->prioritizeExactCriteriaMatches($ranked, $normalized);
            $ranked = $this->attachGeminiReasons(
                $client,
                $rawQuery,
                $ranked,
                $normalized
            );

            return response()->json([
                'success'  => true,
                'query'    => $rawQuery,
                'criteria' => [
                    'occasion'       => $normalized['occasion'],
                    'style'          => $normalized['style'],
                    'primary_flower' => $normalized['primary_flower'],
                    'max_price'      => $normalized['max_price'],
                    'visual_attributes' => $normalized['visual_attributes'],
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
                p.details,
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
                'details'         => $row->details ?? null,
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

    private function prioritizeExactCriteriaMatches(\Illuminate\Support\Collection $ranked, array $criteria): \Illuminate\Support\Collection
    {
        $items = $ranked->map(function (array $product) use ($criteria) {
            $exactMatches = 0;
            $softMatches = 0;

            $occasion = mb_strtolower(trim((string) ($criteria['occasion'] ?? '')));
            $style = mb_strtolower(trim((string) ($criteria['style'] ?? '')));
            $flower = mb_strtolower(trim((string) ($criteria['primary_flower'] ?? '')));

            $productOccasion = mb_strtolower(trim((string) ($product['occasion'] ?? '')));
            $productStyle = mb_strtolower(trim((string) ($product['style'] ?? '')));
            $productFlower = mb_strtolower(trim((string) ($product['primary_flower'] ?? '')));
            $productName = mb_strtolower(trim((string) ($product['name'] ?? '')));

            if ($occasion !== '' && ($productOccasion !== '' && mb_stripos($productOccasion, $occasion) !== false)) {
                $exactMatches++;
            } elseif ($occasion !== '' && mb_stripos($productName, $occasion) !== false) {
                $softMatches++;
            }

            if ($style !== '' && ($productStyle !== '' && mb_stripos($productStyle, $style) !== false)) {
                $exactMatches++;
            } elseif ($style !== '' && mb_stripos($productName, $style) !== false) {
                $softMatches++;
            }

            if ($flower !== '' && ($productFlower !== '' && mb_stripos($productFlower, $flower) !== false)) {
                $exactMatches++;
            } elseif ($flower !== '' && mb_stripos($productName, $flower) !== false) {
                $softMatches++;
            }

            $maxPrice = (float) ($criteria['max_price'] ?? 0);
            if ($maxPrice > 0 && (float) $product['effective_price'] <= $maxPrice) {
                $exactMatches++;
            }

            foreach (($criteria['visual_attributes'] ?? []) as $attribute) {
                $attribute = mb_strtolower(trim((string) $attribute));
                if ($attribute === '') continue;

                $searchText = mb_strtolower(
                    implode(' ', [
                        (string) ($product['name'] ?? ''),
                        (string) ($product['details'] ?? ''),
                        (string) ($product['style'] ?? ''),
                    ])
                );
                if (mb_stripos($searchText, $attribute) !== false) {
                    $exactMatches++;
                }
            }

            $product['_exact_match_count'] = $exactMatches;
            $product['_soft_match_count'] = $softMatches;
            return $product;
        });

        return $items
            ->sort(function (array $a, array $b) {
                $exactDiff = $b['_exact_match_count'] <=> $a['_exact_match_count'];
                if ($exactDiff !== 0) return $exactDiff;

                $softDiff = $b['_soft_match_count'] <=> $a['_soft_match_count'];
                if ($softDiff !== 0) return $softDiff;

                $scoreDiff = $b['score'] <=> $a['score'];
                if ($scoreDiff !== 0) return $scoreDiff;

                return $b['id'] <=> $a['id'];
            })
            ->map(function (array $product) {
                unset($product['_exact_match_count'], $product['_soft_match_count']);
                return $product;
            })
            ->values();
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
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(k|nghìn|ngan|tr|triệu)\b/iu', $query, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $unit = mb_strtolower($m[2]);
            $maxPrice = str_starts_with($unit, 'tr') ? (int) round($num * 1000000) : (int) round($num * 1000);
        } elseif (preg_match('/(?:dưới|tầm|khoảng|tối đa|không quá|trở xuống|đến|<=)\s*(\d+(?:[.,]\d+)?)\s*(?:nghìn|ngàn|k|triệu|tr)?/iu', $query, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $hasMillionUnit = preg_match('/(?:\d+(?:[.,]\d+)?)\s*(?:triệu|tr)\b/iu', $query) === 1;
            $hasThousandUnit = preg_match('/(?:\d+(?:[.,]\d+)?)\s*(?:nghìn|ngàn|k)\b/iu', $query) === 1;

            if ($hasMillionUnit) {
                $maxPrice = (int) round($num * 1000000);
            } elseif ($hasThousandUnit) {
                $maxPrice = (int) round($num * 1000);
            } elseif ($num < 10000) {
                $maxPrice = (int) round($num * 1000);
            } else {
                $maxPrice = (int) round($num);
            }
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

        $visualAttributes = [];
        if (preg_match_all('/giấy\s*(?:gói|bọc|wrap)?\s*(?:màu\s*)?(trắng|đen|hồng|đỏ|xanh|be|kem)/iu', $query, $visualMatches)) {
            foreach (array_unique(array_map('mb_strtolower', $visualMatches[0])) as $visualMatch) {
                $visualAttributes[] = trim(preg_replace('/\s+/u', ' ', $visualMatch));
            }
        }
        foreach (['nơ đỏ', 'nơ hồng', 'nơ trắng', 'nơ đen', 'ribbon đỏ', 'ribbon hồng', 'ribbon trắng', 'ribbon đen'] as $visualTerm) {
            if (mb_stripos($lower, $visualTerm) !== false) {
                $visualAttributes[] = $visualTerm;
            }
        }
        $visualAttributes = array_values(array_unique($visualAttributes));

        $keywords = preg_split('/[\s,]+/u', $lower) ?: [];
        $keywords = array_values(array_filter($keywords, fn ($w) => mb_strlen($w) > 1));

        return array_merge([
            'occasion'       => $occasion,
            'style'          => $style,
            'primary_flower' => $primaryFlower,
            'max_price'      => $maxPrice,
            'keywords'       => $keywords,
            'visual_attributes' => $visualAttributes,
        ], array_filter($extraFilters, fn ($v) => $v !== null && $v !== ''));
    }

    private function analyzeQuery(GeminiClient $client, string $query, array $extraFilters): array
    {
        $model = (string) (config('services.gemini.chat_model') ?? 'gemini-2.5-flash');
        $fallback = $this->fallbackCriteria($query, $extraFilters);

        $prompt = "Phân tích yêu cầu mua hoa sau thành JSON hợp lệ duy nhất (không markdown, không giải thích):\n"
            . "{\"occasion\": string|null, \"style\": string|null, \"primary_flower\": string|null, \"max_price\": number|null, \"keywords\": string[], \"visual_attributes\": string[]}\n"
            . "Quy ước đơn vị tiền VNĐ: \"200\" hoặc \"200k\" nghĩa là 200000, \"2 triệu\" nghĩa là 2000000. "
            . "Nếu người dùng nói \"trở xuống\", \"dưới\", \"tối đa\" hoặc \"không quá\", max_price phải là trần số tiền. "
            . "visual_attributes gồm chi tiết ngoại hình rõ ràng như màu giấy gói, kiểu giấy gói, màu nơ, kiểu ribbon, kích thước, màu hoa phụ. "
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
                    'visual_attributes' => !empty($decoded['visual_attributes']) ? $decoded['visual_attributes'] : [],
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Gemini analyzeQuery fallback: ' . $e->getMessage());
        }

        return $fallback;
    }

    private function attachGeminiReasons(
        ?GeminiClient $client,
        string $rawQuery,
        \Illuminate\Support\Collection $ranked,
        array $criteria
    ): \Illuminate\Support\Collection {
        $fallbackReasons = $ranked->mapWithKeys(function (array $product) use ($criteria) {
            $matches = [];
            if (!empty($criteria['occasion'])) $matches[] = 'thích hợp cho dịp ' . mb_strtolower($criteria['occasion']);
            if (!empty($criteria['style'])) $matches[] = 'phong cách ' . mb_strtolower($criteria['style']) . ' nhẹ nhàng';
            if (!empty($criteria['primary_flower'])) $matches[] = 'điểm nhấn bằng hoa ' . mb_strtolower($criteria['primary_flower']);
            if (!empty($criteria['max_price'])) $matches[] = 'giá nằm trong khoản ngân sách đã chọn';

            $reason = $matches
                ? implode(', ', $matches) . '.'
                : 'Phù hợp với mô tả và yêu cầu bạn đã nhập.';

            return [(int) $product['id'] => mb_ucfirst($reason)];
        });

        if (!$client || $ranked->isEmpty()) {
            return $ranked->map(fn (array $product) => array_merge(
                $product,
                ['reason' => $fallbackReasons[(int) $product['id']] ?? 'Phù hợp với yêu cầu tìm kiếm của bạn.']
            ));
        }

        $model = (string) (config('services.gemini.chat_model') ?? 'gemini-2.5-flash');

        return $ranked->map(function (array $product) use (
            $client,
            $model,
            $rawQuery,
            $criteria,
            $fallbackReasons
        ) {
            $id = (int) $product['id'];
            $cacheKey = 'gemini_reason:v2:' . md5($rawQuery . '|' . $id . '|' . json_encode($criteria));

            $reason = Cache::remember($cacheKey, now()->addHours(24), function () use (
                $client,
                $model,
                $rawQuery,
                $criteria,
                $product,
                $fallbackReasons,
                $id
            ) {
                $fallback = $fallbackReasons[$id] ?? 'Phù hợp với yêu cầu tìm kiếm của bạn.';
                $imagePart = $this->resolveGeminiImagePart($product);

                if (!$imagePart) {
                    return $fallback;
                }

                $prompt = "Phân tích ảnh sản phẩm hoa này và viết một lý do tư vấn ngắn bằng tiếng Việt "
                    . "(1-2 câu) vì sao mẫu hoa có thể phù hợp với yêu cầu của khách.\n"
                    . "Yêu cầu khách: " . json_encode($rawQuery, JSON_UNESCAPED_UNICODE) . "\n"
                    . "Tên sản phẩm: " . ($product['name'] ?? '') . "\n"
                    . "Mô tả: " . ($product['details'] ?? '') . "\n"
                    . "Tiêu chí đã phân tích: " . json_encode($criteria, JSON_UNESCAPED_UNICODE) . "\n"
                    . "Trả lời bằng JSON duy nhất, không markdown: "
                    . "{\"flower_color\":[\"màu sắc\"],\"wrap_color\":[\"màu giấy gói nhìn thấy\"],\"reason\":\"lý do ngắn bằng tiếng Việt\"}. "
                    . "Tách rõ màu hoa khỏi màu giấy gói. Giấy gói là phần giấy bao bên ngoài bó, không phải màu của hoa. "
                    . "Màu hoa là màu cánh hoa; màu giấy gói là màu lớp giấy bọc. "
                    . "Chỉ nêu wrap_color khớp chính xác yêu cầu. Không ghi màu hoa thay cho màu giấy gói. "
                    . "Nếu yêu cầu đề cập màu giấy gói, reason chỉ được ghi khi màu giấy gói trong ảnh khớp; bắt đầu bằng \"Giấy gói màu ...\". "
                    . "Nếu không thấy chắc chắn màu giấy gói hoặc không khớp, reason phải rỗng.";

                try {
                    $response = $client->generativeModel($model)->generateContent(
                        new TextPart($prompt),
                        $imagePart
                    );
                    $text = method_exists($response, 'text') ? (string) $response->text() : '';
                    $text = trim(preg_replace('/^```(?:text)?\s*|\s*```$/i', '', $text));

                    $jsonText = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text));
                    $visionData = json_decode($jsonText, true);

                    if (!is_array($visionData)) {
                        $text = trim($text);
                        if ($text === '') {
                            return $fallback;
                        }
                        $visionData = ['reason' => $text, 'wrap_color' => []];
                    }

                    $reason = trim((string) ($visionData['reason'] ?? ''));
                    $wrapColors = collect($visionData['wrap_color'] ?? [])
                        ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                        ->map(fn ($value) => mb_strtolower(trim($value)))
                        ->values();

                    if ($reason === '' || $wrapColors->isEmpty()) {
                        return $fallback;
                    }

                    $requestedTerms = collect($criteria['visual_attributes'] ?? [])
                        ->map(fn ($value) => mb_strtolower(trim((string) $value)))
                        ->filter()
                        ->values();

                    $requestedWrapTerms = $requestedTerms->filter(
                        fn ($term) => mb_stripos($term, 'giấy') !== false
                            || mb_stripos($term, 'gói') !== false
                    );

                    if ($requestedWrapTerms->isNotEmpty()) {
                        $confirmedWrapMatch = $requestedWrapTerms->contains(function ($term) use ($wrapColors) {
                            $termLower = mb_strtolower($term);
                            foreach (['trắng', 'den', 'đen', 'hồng', 'đỏ', 'xanh', 'be', 'kem'] as $color) {
                                if (mb_stripos($termLower, $color) === false) continue;
                                foreach ($wrapColors as $wrapColor) {
                                    if (mb_stripos($wrapColor, $color) !== false) {
                                        return true;
                                    }
                                }
                            }
                            return false;
                        });

                        if (!$confirmedWrapMatch) {
                            return $fallback;
                        }
                    }

                    return $reason;
                } catch (\Throwable $e) {
                    Log::warning('Gemini image reason fallback: ' . $e->getMessage());
                    return $fallback;
                }
            });

            return array_merge($product, ['reason' => $reason]);
        });
    }

    private function resolveGeminiImagePart(array $product): ?ImagePart
    {
        $rawImage = trim((string) ($product['image'] ?? ''));
        if ($rawImage === '') {
            return null;
        }

        $bytes = null;
        $mimeType = null;

        if (preg_match('/^https?:\/\//i', $rawImage)) {
            try {
                $response = Http::timeout(15)->get($rawImage);
                if (!$response->successful()) return null;
                $bytes = $response->body();
                $mimeType = $response->header('Content-Type');
            } catch (\Throwable $e) {
                Log::warning('Không tải được ảnh sản phẩm để phân tích: ' . $e->getMessage());
                return null;
            }
        } else {
            $clean = ltrim(preg_replace('/^\/?(?:storage\/)?(?:images\/)?/i', '', $rawImage), '/');
            $candidates = [
                public_path('storage/images/' . $clean),
                public_path('storage/' . $clean),
                public_path('images/' . $clean),
                public_path($rawImage),
            ];

            foreach (array_unique($candidates) as $path) {
                if (is_file($path)) {
                    $bytes = file_get_contents($path);
                    $mimeType = function_exists('mime_content_type')
                        ? mime_content_type($path)
                        : null;
                    break;
                }
            }
        }

        if (!is_string($bytes) || $bytes === '') {
            return null;
        }

        $mimeType = strtolower(trim(explode(';', (string) $mimeType)[0]));
        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'], true)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detected = $finfo ? finfo_buffer($finfo, $bytes) : null;
            if ($finfo) finfo_close($finfo);
            $mimeType = $detected ?: 'image/jpeg';
        }

        $mimeEnum = match ($mimeType) {
            'image/png' => MimeType::IMAGE_PNG,
            'image/webp' => MimeType::IMAGE_WEBP,
            'image/heic' => MimeType::IMAGE_HEIC,
            'image/heif' => MimeType::IMAGE_HEIF,
            default => MimeType::IMAGE_JPEG,
        };

        return new ImagePart($mimeEnum, base64_encode($bytes));
    }

    private function normalizeMaxPrice(float $rawMaxPrice): float
    {
        if ($rawMaxPrice > 0 && $rawMaxPrice < 10000) {
            return $rawMaxPrice * 1000;
        }

        if ($rawMaxPrice >= 10000 && $rawMaxPrice < 100000) {
            return $rawMaxPrice * 1000;
        }

        return $rawMaxPrice;
    }

    private function normalizeCriteria(string $rawQuery, array $analyzed): array
    {
        $occasion = !empty($analyzed['occasion']) ? trim((string) $analyzed['occasion']) : null;
        $style = !empty($analyzed['style']) ? trim((string) $analyzed['style']) : null;
        $primaryFlower = !empty($analyzed['primary_flower']) ? trim((string) $analyzed['primary_flower']) : null;

        $rawMaxPrice = (isset($analyzed['max_price']) && is_numeric($analyzed['max_price']))
            ? (float) $analyzed['max_price']
            : 0;

        $fallbackMaxPrice = $this->fallbackCriteria($rawQuery, [])['max_price'];
        $maxPrice = $fallbackMaxPrice > 0
            ? (float) $fallbackMaxPrice
            : ($rawMaxPrice > 0 ? $this->normalizeMaxPrice($rawMaxPrice) : null);

        $keywords = collect($analyzed['keywords'] ?? [])
            ->filter(fn ($k) => is_string($k) && mb_strlen(trim($k)) > 1)
            ->map(fn ($k) => mb_strtolower(trim($k)))
            ->unique()
            ->values()
            ->all();

        $visualAttributes = collect($analyzed['visual_attributes'] ?? [])
            ->filter(fn ($v) => is_string($v) && mb_strlen(trim($v)) > 1)
            ->map(fn ($v) => mb_strtolower(trim($v)))
            ->unique()
            ->values()
            ->all();

        foreach ($visualAttributes as $attribute) {
            $keywords[] = mb_strtolower($attribute);
        }
        $keywords = array_values(array_unique($keywords));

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
            'visual_attributes' => $visualAttributes,
            'embedding_text' => $embeddingText,
        ];
    }

    private function isFuneralContext(string $rawQuery, ?string $occasion): bool
    {
        $text = mb_strtolower($rawQuery . ' ' . ($occasion ?? ''));
        return mb_strpos($text, 'chia buồn') !== false || mb_strpos($text, 'tang lễ') !== false || mb_strpos($text, 'viếng') !== false;
    }
}