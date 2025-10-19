<?php
/**
 * Smart Service Parser - محلل ذكي للخدمات
 * يقرأ اسم الخدمة ويستخرج المنصة ونوع الخدمة تلقائياً
 */

class SmartServiceParser {
    
    /**
     * قاموس المنصات - يدعم العربية والإنجليزية والكلمات المختصرة
     */
    private static $platformPatterns = [
        'TikTok' => [
            'ar' => 'تيك توك',
            'patterns' => [
                '/tiktok/i', '/tik tok/i', '/tt\b/i', '/تيكتوك/u', '/تيك توك/u',
                '/ティックトック/u', '/틱톡/u'
            ]
        ],
        'Instagram' => [
            'ar' => 'انستقرام',
            'patterns' => [
                '/instagram/i', '/insta\b/i', '/ig\b/i', '/انستقرام/u', '/انستغرام/u',
                '/انستا/u', '/إنستقرام/u', '/インスタグラム/u', '/인스타그램/u'
            ]
        ],
        'Facebook' => [
            'ar' => 'فيسبوك',
            'patterns' => [
                '/facebook/i', '/fb\b/i', '/فيسبوك/u', '/فيس بوك/u',
                '/الفيسبوك/u', '/フェイスブック/u', '/페이스북/u'
            ]
        ],
        'YouTube' => [
            'ar' => 'يوتيوب',
            'patterns' => [
                '/youtube/i', '/yt\b/i', '/يوتيوب/u', '/يوتوب/u',
                '/اليوتيوب/u', '/ユーチューブ/u', '/유튜브/u'
            ]
        ],
        'Twitter' => [
            'ar' => 'تويتر',
            'patterns' => [
                '/twitter/i', '/tweet/i', '/تويتر/u', '/توتير/u',
                '/التويتر/u', '/ツイッター/u', '/트위터/u'
            ]
        ],
        'X' => [
            'ar' => 'إكس',
            'patterns' => [
                '/\bx\b/i', '/x\.com/i', '/x platform/i', '/إكس/u'
            ]
        ],
        'Snapchat' => [
            'ar' => 'سناب شات',
            'patterns' => [
                '/snapchat/i', '/snap\b/i', '/سناب شات/u', '/سناب/u',
                '/السناب/u', '/スナップチャット/u', '/스냅챗/u'
            ]
        ],
        'Telegram' => [
            'ar' => 'تيليجرام',
            'patterns' => [
                '/telegram/i', '/تيليجرام/u', '/تليجرام/u', '/التيليجرام/u',
                '/テレグラム/u', '/텔레그램/u'
            ]
        ],
        'WhatsApp' => [
            'ar' => 'واتساب',
            'patterns' => [
                '/whatsapp/i', '/whats app/i', '/wa\b/i', '/واتساب/u',
                '/واتس اب/u', '/الواتساب/u', '/ワッツアップ/u', '/왓츠앱/u'
            ]
        ],
        'LinkedIn' => [
            'ar' => 'لينكد إن',
            'patterns' => [
                '/linkedin/i', '/linked in/i', '/لينكد إن/u', '/لينكدان/u',
                '/لينكد ان/u', '/リンクトイン/u', '/링크드인/u'
            ]
        ],
        'Pinterest' => [
            'ar' => 'بينترست',
            'patterns' => [
                '/pinterest/i', '/بينترست/u', '/البينترست/u',
                '/ピンタレスト/u', '/핀터레스트/u'
            ]
        ],
        'Reddit' => [
            'ar' => 'ريديت',
            'patterns' => [
                '/reddit/i', '/ريديت/u', '/الريديت/u', '/レディット/u', '/레딧/u'
            ]
        ],
        'Discord' => [
            'ar' => 'ديسكورد',
            'patterns' => [
                '/discord/i', '/ديسكورد/u', '/الديسكورد/u', '/ディスコード/u', '/디스코드/u'
            ]
        ],
        'Twitch' => [
            'ar' => 'تويتش',
            'patterns' => [
                '/twitch/i', '/تويتش/u', '/التويتش/u', '/ツイッチ/u', '/트위치/u'
            ]
        ],
        'Spotify' => [
            'ar' => 'سبوتيفاي',
            'patterns' => [
                '/spotify/i', '/سبوتيفاي/u', '/سبوتفاي/u', '/スポティファイ/u', '/스포티파이/u'
            ]
        ],
        'SoundCloud' => [
            'ar' => 'ساوند كلاود',
            'patterns' => [
                '/soundcloud/i', '/sound cloud/i', '/ساوند كلاود/u', '/サウンドクラウド/u', '/사운드클라우드/u'
            ]
        ],
        'Clubhouse' => [
            'ar' => 'كلوب هاوس',
            'patterns' => [
                '/clubhouse/i', '/club house/i', '/كلوب هاوس/u', '/クラブハウス/u', '/클럽하우스/u'
            ]
        ]
    ];
    
    /**
     * قاموس أنواع الخدمات - يدعم العربية والإنجليزية
     */
    private static $serviceTypePatterns = [
        'Followers' => [
            'ar' => 'متابعين',
            'patterns' => [
                '/followers?/i', '/follow\b/i', '/متابع/u', '/متابعين/u',
                '/متابعون/u', '/فولو/u', '/フォロワー/u', '/팔로워/u'
            ],
            'priority' => 1
        ],
        'Likes' => [
            'ar' => 'إعجابات',
            'patterns' => [
                '/likes?/i', '/like\b/i', '/❤/u', '/إعجاب/u', '/اعجابات/u',
                '/لايك/u', '/لايكات/u', '/ライク/u', '/좋아요/u'
            ],
            'priority' => 2
        ],
        'Views' => [
            'ar' => 'مشاهدات',
            'patterns' => [
                '/views?/i', '/view\b/i', '/watch/i', '/مشاهدة/u', '/مشاهدات/u',
                '/عرض/u', '/ビュー/u', '/조회수/u'
            ],
            'priority' => 3
        ],
        'Comments' => [
            'ar' => 'تعليقات',
            'patterns' => [
                '/comments?/i', '/comment\b/i', '/تعليق/u', '/تعليقات/u',
                '/كومنت/u', '/コメント/u', '/댓글/u'
            ],
            'priority' => 4
        ],
        'Shares' => [
            'ar' => 'مشاركات',
            'patterns' => [
                '/shares?/i', '/share\b/i', '/repost/i', '/مشاركة/u', '/مشاركات/u',
                '/شير/u', '/シェア/u', '/공유/u'
            ],
            'priority' => 5
        ],
        'Subscribers' => [
            'ar' => 'مشتركين',
            'patterns' => [
                '/subscriber/i', '/subscribe/i', '/subs?\b/i', '/مشترك/u',
                '/مشتركين/u', '/اشتراك/u', '/登録者/u', '/구독자/u'
            ],
            'priority' => 6
        ],
        'Saves' => [
            'ar' => 'حفظ',
            'patterns' => [
                '/saves?/i', '/save\b/i', '/bookmark/i', '/حفظ/u',
                '/محفوظات/u', '/セーブ/u', '/저장/u'
            ],
            'priority' => 7
        ],
        'Story Views' => [
            'ar' => 'مشاهدات القصص',
            'patterns' => [
                '/story\s*view/i', '/story/i', '/stories/i', '/ستوري/u',
                '/قصة/u', '/قصص/u', '/ストーリー/u', '/스토리/u'
            ],
            'priority' => 8
        ],
        'Live Stream' => [
            'ar' => 'بث مباشر',
            'patterns' => [
                '/live\s*stream/i', '/live\s*view/i', '/live/i', '/بث مباشر/u',
                '/لايف/u', '/ライブ/u', '/라이브/u'
            ],
            'priority' => 9
        ],
        'Reactions' => [
            'ar' => 'تفاعلات',
            'patterns' => [
                '/reaction/i', '/react/i', '/emoji/i', '/تفاعل/u',
                '/تفاعلات/u', '/リアクション/u', '/반응/u'
            ],
            'priority' => 10
        ],
        'Friends' => [
            'ar' => 'أصدقاء',
            'patterns' => [
                '/friends?/i', '/friend request/i', '/أصدقاء/u', '/صديق/u',
                '/友達/u', '/친구/u'
            ],
            'priority' => 11
        ],
        'Members' => [
            'ar' => 'أعضاء',
            'patterns' => [
                '/members?/i', '/member\b/i', '/عضو/u', '/أعضاء/u',
                '/メンバー/u', '/멤버/u'
            ],
            'priority' => 12
        ],
        'Engagement' => [
            'ar' => 'تفاعل',
            'patterns' => [
                '/engagement/i', '/engage/i', '/interaction/i', '/تفاعل/u',
                '/エンゲージメント/u', '/참여/u'
            ],
            'priority' => 13
        ],
        'Reach' => [
            'ar' => 'وصول',
            'patterns' => [
                '/reach/i', '/impression/i', '/وصول/u', '/انتشار/u',
                '/リーチ/u', '/도달/u'
            ],
            'priority' => 14
        ],
        'Plays' => [
            'ar' => 'تشغيل',
            'patterns' => [
                '/plays?/i', '/play\b/i', '/listen/i', '/تشغيل/u',
                '/プレイ/u', '/재생/u'
            ],
            'priority' => 15
        ],
        'Downloads' => [
            'ar' => 'تنزيلات',
            'patterns' => [
                '/downloads?/i', '/download\b/i', '/تنزيل/u', '/تحميل/u',
                '/ダウンロード/u', '/다운로드/u'
            ],
            'priority' => 16
        ]
    ];
    
    /**
     * تحليل اسم ووصف الخدمة واستخراج المنصة والنوع - متقدم
     * 
     * @param string $serviceName اسم الخدمة
     * @param string $description وصف الخدمة (اختياري)
     * @return array ['platform' => string, 'platform_ar' => string, 'type' => string, 'type_ar' => string, 'quality' => string, 'speed' => string]
     */
    public static function parseService($serviceName, $description = '') {
        $result = [
            'platform' => 'Other',
            'platform_ar' => 'أخرى',
            'type' => 'General',
            'type_ar' => 'عام',
            'confidence' => 0,
            'quality' => 'normal',
            'speed' => 'normal'
        ];
        
        // دمج الاسم والوصف للتحليل الأفضل
        $fullText = $serviceName . ' ' . $description;
        $cleanName = self::cleanText($fullText);
        
        // استخراج المنصة
        $platformResult = self::extractPlatform($cleanName);
        if ($platformResult) {
            $result['platform'] = $platformResult['name'];
            $result['platform_ar'] = $platformResult['name_ar'];
            $result['confidence'] += $platformResult['confidence'];
        }
        
        // استخراج نوع الخدمة
        $typeResult = self::extractServiceType($cleanName);
        if ($typeResult) {
            $result['type'] = $typeResult['name'];
            $result['type_ar'] = $typeResult['name_ar'];
            $result['confidence'] += $typeResult['confidence'];
        }
        
        // تحليل الجودة والسرعة
        $result['quality'] = self::detectQuality($cleanName);
        $result['speed'] = self::detectSpeed($cleanName);
        
        // تطبيع نسبة الثقة
        $result['confidence'] = min(100, $result['confidence']);
        
        return $result;
    }
    
    /**
     * اكتشاف جودة الخدمة
     */
    private static function detectQuality($text) {
        if (preg_match('/premium|vip|high\s*quality|real|hq|guaranteed|instant|best/i', $text)) {
            return 'premium';
        }
        
        if (preg_match('/cheap|low|basic|standard/i', $text)) {
            return 'standard';
        }
        
        return 'normal';
    }
    
    /**
     * اكتشاف سرعة التنفيذ
     */
    private static function detectSpeed($text) {
        if (preg_match('/instant|fast|quick|rapid|سريع|immediate/i', $text)) {
            return 'fast';
        }
        
        if (preg_match('/slow|gradual|natural|تدريجي|slow\s*speed/i', $text)) {
            return 'slow';
        }
        
        return 'normal';
    }
    
    /**
     * تنظيف النص
     */
    private static function cleanText($text) {
        // إزالة الأحرف الخاصة والرموز
        $text = preg_replace('/[🔥⚡✨💎🎯🌟⭐️🏆👑💫✅🎉🚀]/u', '', $text);
        // تحويل إلى lowercase
        $text = mb_strtolower($text, 'UTF-8');
        // إزالة المسافات الزائدة
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
    
    /**
     * استخراج المنصة
     */
    private static function extractPlatform($text) {
        $bestMatch = null;
        $maxConfidence = 0;
        
        foreach (self::$platformPatterns as $platform => $config) {
            foreach ($config['patterns'] as $pattern) {
                if (preg_match($pattern, $text)) {
                    // حساب الثقة بناءً على موقع التطابق
                    $confidence = 50;
                    
                    // إذا كان في بداية النص = ثقة أعلى
                    if (preg_match('/^' . str_replace('/', '\/', $pattern) . '/', $text)) {
                        $confidence = 80;
                    }
                    
                    // إذا كان التطابق كلمة كاملة = ثقة أعلى
                    if (preg_match('/\b' . str_replace('/', '\/', $pattern) . '\b/', $text)) {
                        $confidence += 10;
                    }
                    
                    if ($confidence > $maxConfidence) {
                        $maxConfidence = $confidence;
                        $bestMatch = [
                            'name' => $platform,
                            'name_ar' => $config['ar'],
                            'confidence' => $confidence
                        ];
                    }
                }
            }
        }
        
        return $bestMatch;
    }
    
    /**
     * استخراج نوع الخدمة
     */
    private static function extractServiceType($text) {
        $bestMatch = null;
        $maxConfidence = 0;
        
        foreach (self::$serviceTypePatterns as $type => $config) {
            foreach ($config['patterns'] as $pattern) {
                if (preg_match($pattern, $text)) {
                    // حساب الثقة
                    $confidence = 40;
                    
                    // إعطاء أولوية للأنواع الأكثر شيوعاً
                    $confidence += (20 - $config['priority']);
                    
                    // إذا كان التطابق كلمة كاملة = ثقة أعلى
                    if (preg_match('/\b' . str_replace('/', '\/', $pattern) . '\b/', $text)) {
                        $confidence += 15;
                    }
                    
                    if ($confidence > $maxConfidence) {
                        $maxConfidence = $confidence;
                        $bestMatch = [
                            'name' => $type,
                            'name_ar' => $config['ar'],
                            'confidence' => $confidence
                        ];
                    }
                }
            }
        }
        
        return $bestMatch;
    }
    
    /**
     * معالجة دفعة من الخدمات
     * 
     * @param array $services مصفوفة الخدمات
     * @return array الخدمات بعد التحليل
     */
    public static function batchParse($services) {
        $results = [];
        
        foreach ($services as $service) {
            $serviceName = $service['name'] ?? '';
            $parsed = self::parseService($serviceName);
            
            $results[] = array_merge($service, [
                'parsed_platform' => $parsed['platform'],
                'parsed_platform_ar' => $parsed['platform_ar'],
                'parsed_type' => $parsed['type'],
                'parsed_type_ar' => $parsed['type_ar'],
                'parse_confidence' => $parsed['confidence']
            ]);
        }
        
        return $results;
    }
    
    /**
     * الحصول على قائمة المنصات المدعومة
     */
    public static function getSupportedPlatforms() {
        $platforms = [];
        foreach (self::$platformPatterns as $platform => $config) {
            $platforms[$platform] = $config['ar'];
        }
        return $platforms;
    }
    
    /**
     * الحصول على قائمة أنواع الخدمات المدعومة
     */
    public static function getSupportedServiceTypes() {
        $types = [];
        foreach (self::$serviceTypePatterns as $type => $config) {
            $types[$type] = $config['ar'];
        }
        return $types;
    }
}

