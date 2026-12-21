<?php
declare(strict_types=1);

/**
 * بيانات البداية. الأسعار بالقرش (18000 = 180.00 جنيه للكيلو).
 * يقدر صاحب المحل يعدّلها كلها من لوحة الإدارة.
 */

return [
    [
        'name' => 'اللب', 'name_en' => 'Seeds', 'slug' => 'lub',
        'products' => [
            ['name' => 'لب سوري', 'name_en' => 'Syrian seeds',      'slug' => 'lub-soury',  'price' => 18000, 'tone' => 'syrian', 'image' => 'pouch-syrian.webp', 'featured' => true,  'blurb' => 'لب عباد الشمس المحمص بالملح، حبة كبيرة وقشرة سهلة الفتح.'],
            ['name' => 'لب سوبر', 'name_en' => 'Super seeds',      'slug' => 'lub-super',  'price' => 22000, 'tone' => 'super',  'image' => 'pouch-super.webp',  'featured' => true,  'blurb' => 'لب قرع بحبة عريضة ولون ذهبي، تحميص خفيف يحافظ على طراوته.'],
            ['name' => 'لب خشب', 'name_en' => 'Wood seeds',       'slug' => 'lub-khashab', 'price' => 20000, 'tone' => 'wood',  'image' => 'pouch-wood.webp',   'featured' => true,  'blurb' => 'حبة طويلة ورفيعة بطعم محمص أعمق، الأشهر مع الشاي.'],
            ['name' => 'لب أبيض', 'name_en' => 'White seeds',      'slug' => 'lub-abyad',  'price' => 19000, 'tone' => 'white',  'image' => 'pouch-white.webp',  'featured' => true,  'blurb' => 'لب بطيخ أبيض بقشرة ناعمة وطعم هادئ، مناسب للعزومات.'],
            ['name' => 'لب أسمر', 'name_en' => 'Brown seeds',      'slug' => 'lub-asmar',  'price' => 17500, 'blurb' => 'لب عباد شمس بتحميص غامق وملح أقل.'],
            ['name' => 'لب بالليمون', 'name_en' => 'Lemon seeds',  'slug' => 'lub-lemon',  'price' => 19500, 'blurb' => 'لب سوري متبّل بالليمون، حموضة خفيفة بعد التحميص.'],
            ['name' => 'لب بالشطة', 'name_en' => 'Chilli seeds',    'slug' => 'lub-chili',  'price' => 19500, 'blurb' => 'لب سوري بخلطة شطة، حرارة متوسطة.'],
        ],
    ],
    [
        'name' => 'المكسرات', 'name_en' => 'Nuts', 'slug' => 'nuts',
        'products' => [
            ['name' => 'فستق', 'name_en' => 'Pistachios',          'slug' => 'pistachio',      'price' => 95000, 'featured' => true, 'blurb' => 'فستق محمص بالقشر مع ملح خفيف، يتحمّص كل يوم على دفعات.'],
            ['name' => 'فستق مقشر', 'name_en' => 'Peeled pistachios',     'slug' => 'pistachio-peeled','price' => 125000, 'blurb' => 'حبّ فستق أخضر مقشر، للحلويات أو للتقديم.'],
            ['name' => 'كاجو', 'name_en' => 'Cashews',          'slug' => 'cashew',          'price' => 88000, 'featured' => true, 'blurb' => 'كاجو كامل درجة أولى، تحميص فاتح وملح ناعم.'],
            ['name' => 'كاجو بالجبنة', 'name_en' => 'Cheese cashews',  'slug' => 'cashew-cheese',   'price' => 92000, 'blurb' => 'كاجو مغطى بخلطة الجبنة، يُحضّر بكميات صغيرة.'],
            ['name' => 'لوز', 'name_en' => 'Almonds',           'slug' => 'almond',          'price' => 72000, 'blurb' => 'لوز محمص بالقشرة، مقرمش وبدون زيت زائد.'],
            ['name' => 'لوز مدخن', 'name_en' => 'Smoked almonds',      'slug' => 'almond-smoked',   'price' => 78000, 'blurb' => 'لوز بنكهة التدخين، طعم أعمق وملح أقل.'],
            ['name' => 'بندق', 'name_en' => 'Hazelnuts',          'slug' => 'hazelnut',        'price' => 86000, 'blurb' => 'بندق تركي محمص، يستخدم كمان في خلطات الشوكولاتة.'],
            ['name' => 'عين جمل', 'name_en' => 'Walnuts',       'slug' => 'walnut',          'price' => 90000, 'blurb' => 'عين جمل نصفين، لونه فاتح وطعمه غير مُر.'],
            ['name' => 'سوداني', 'name_en' => 'Peanuts',        'slug' => 'peanut',          'price' => 22000, 'featured' => true, 'blurb' => 'سوداني بلدي محمص على دفعات صغيرة طول اليوم.'],
            ['name' => 'مكاديميا', 'name_en' => 'Macadamia',      'slug' => 'macadamia',       'price' => 140000, 'blurb' => 'مكاديميا بقشرة مفتوحة، أغلى المكسرات وأنعمها.'],
            ['name' => 'بيكان', 'name_en' => 'Pecans',         'slug' => 'pecan',           'price' => 110000, 'blurb' => 'بيكان أمريكي، حلو بطبيعته ومناسب للحلويات.'],
            ['name' => 'ميكس مكسرات', 'name_en' => 'Mixed nuts',   'slug' => 'nuts-mix',        'price' => 84000, 'featured' => true, 'blurb' => 'خلطة البيت: كاجو ولوز وبندق وفستق وسوداني.'],
        ],
    ],
    [
        'name' => 'البن', 'name_en' => 'Coffee', 'slug' => 'coffee',
        'products' => [
            ['name' => 'بن فاتح', 'name_en' => 'Light roast',        'slug' => 'coffee-light',       'price' => 45000, 'featured' => true, 'blurb' => 'تحميص فاتح بحموضة واضحة، يُطحن على مزاجك.'],
            ['name' => 'بن وسط', 'name_en' => 'Medium roast',         'slug' => 'coffee-medium',      'price' => 45000, 'featured' => true, 'blurb' => 'التحميص الوسط، الأكثر طلبًا للقهوة التركي.'],
            ['name' => 'بن غامق', 'name_en' => 'Dark roast',        'slug' => 'coffee-dark',        'price' => 45000, 'blurb' => 'تحميص غامق بجسم تقيل ومرارة واضحة.'],
            ['name' => 'فاتح محوج', 'name_en' => 'Light + cardamom',      'slug' => 'coffee-light-spiced', 'price' => 48000, 'blurb' => 'بن فاتح مع حبهان مطحون طازج.'],
            ['name' => 'وسط محوج', 'name_en' => 'Medium + cardamom',       'slug' => 'coffee-medium-spiced','price' => 48000, 'blurb' => 'بن وسط بالحبهان، نسبة التحويج تتظبط على طلبك.'],
            ['name' => 'غامق محوج', 'name_en' => 'Dark + cardamom',      'slug' => 'coffee-dark-spiced',  'price' => 48000, 'blurb' => 'بن غامق بالحبهان، للي بيحب الطعم القوي.'],
            ['name' => 'إسبريسو', 'name_en' => 'Espresso blend',        'slug' => 'espresso',            'price' => 52000, 'blurb' => 'خلطة إسبريسو بحبة عربيكا ونسبة روبوستا بسيطة.'],
            ['name' => 'خلطة بدر الدين', 'name_en' => 'Badr Alden blend', 'slug' => 'badr-blend',          'price' => 55000, 'featured' => true, 'blurb' => 'خلطة المحل من أربع أصول، نفس النسبة من سنة 1998.'],
        ],
    ],
    [
        'name' => 'التسالي', 'name_en' => 'Snacks', 'slug' => 'snacks',
        'products' => [
            ['name' => 'حمص', 'name_en' => 'Roasted chickpeas',          'slug' => 'chickpeas',    'price' => 16000, 'blurb' => 'حمص محمص ناشف، بالملح أو بدونه.'],
            ['name' => 'ترمس', 'name_en' => 'Lupin beans',         'slug' => 'lupin',        'price' => 14000, 'blurb' => 'ترمس منقوع وجاهز للأكل.'],
            ['name' => 'ذرة محمصة', 'name_en' => 'Roasted corn',    'slug' => 'corn',         'price' => 15000, 'blurb' => 'ذرة محمصة مقرمشة بحبة كبيرة.'],
            ['name' => 'سوداني مغطى', 'name_en' => 'Coated peanuts',  'slug' => 'coated-peanut','price' => 24000, 'blurb' => 'سوداني بغطاء مقرمش، نكهة أصلية أو بالعسل.'],
        ],
    ],
    [
        'name' => 'الفواكه المجففة', 'name_en' => 'Dried fruit', 'slug' => 'dried-fruit',
        'products' => [
            ['name' => 'زبيب', 'name_en' => 'Raisins',        'slug' => 'raisins',    'price' => 28000, 'blurb' => 'زبيب ذهبي بدون بذر، طري ومش ناشف.'],
            ['name' => 'مشمشية', 'name_en' => 'Dried apricots',      'slug' => 'apricot',    'price' => 38000, 'blurb' => 'مشمش مجفف كامل، حلاوة طبيعية بدون سكر مضاف.'],
            ['name' => 'قراصيا', 'name_en' => 'Prunes',      'slug' => 'prunes',     'price' => 42000, 'blurb' => 'قراصيا كبيرة الحجم ومنزوعة النواة.'],
            ['name' => 'تين مجفف', 'name_en' => 'Dried figs',    'slug' => 'figs',       'price' => 45000, 'featured' => true, 'blurb' => 'تين مجفف طري، يتباع بالوزن حسب الحجم.'],
            ['name' => 'تمر', 'name_en' => 'Dates',         'slug' => 'dates',      'price' => 35000, 'blurb' => 'تمر سيوي ومجدول، حسب المتاح في الفرع.'],
            ['name' => 'مانجو مجففة', 'name_en' => 'Dried mango', 'slug' => 'dried-mango','price' => 52000, 'blurb' => 'شرائح مانجو مجففة بدون سكر.'],
            ['name' => 'توت مجفف', 'name_en' => 'Dried berries',    'slug' => 'dried-berry','price' => 56000, 'blurb' => 'توت أحمر مجفف، حامض خفيف.'],
            ['name' => 'جوز هند', 'name_en' => 'Coconut',     'slug' => 'coconut',    'price' => 30000, 'blurb' => 'شرائح جوز هند محمصة.'],
        ],
    ],
    [
        'name' => 'الحلويات', 'name_en' => 'Sweets', 'slug' => 'sweets',
        'products' => [
            ['name' => 'ملبن', 'name_en' => 'Malban',               'slug' => 'malban',        'price' => 30000, 'blurb' => 'ملبن بالفستق أو السادة، يتقطع قدامك.'],
            ['name' => 'نوجا', 'name_en' => 'Nougat',               'slug' => 'nougat',        'price' => 34000, 'blurb' => 'نوجا بالمكسرات، طرية ومش لازقة.'],
            ['name' => 'شوكولاتة بالبندق', 'name_en' => 'Hazelnut chocolate',   'slug' => 'choco-hazelnut','price' => 48000, 'featured' => true, 'blurb' => 'ألواح شوكولاتة بالبندق المحمص في المحمصة.'],
            ['name' => 'لوز بالشوكولاتة', 'name_en' => 'Chocolate almonds',    'slug' => 'choco-almond',  'price' => 50000, 'blurb' => 'لوز كامل مغطى بشوكولاتة داكنة.'],
            ['name' => 'دراجيه', 'name_en' => 'Dragee',             'slug' => 'dragee',        'price' => 36000, 'blurb' => 'دراجيه ملون للأفراح والمناسبات.'],
            ['name' => 'جيلي', 'name_en' => 'Jelly',               'slug' => 'jelly',         'price' => 26000, 'blurb' => 'جيلي فواكه بقطع كبيرة.'],
            ['name' => 'توفي', 'name_en' => 'Toffee',               'slug' => 'toffee',        'price' => 28000, 'blurb' => 'توفي لبن بطعم الكراميل.'],
            ['name' => 'ملبس', 'name_en' => 'Sugared nuts',               'slug' => 'molabbas',      'price' => 32000, 'blurb' => 'ملبس حمص وسوداني، للمناسبات.'],
        ],
    ],
    [
        'name' => 'بوكسات الهدايا', 'name_en' => 'Gift boxes', 'slug' => 'gifts',
        'products' => [
            ['name' => 'بوكس العيلة', 'name_en' => 'Family box',  'slug' => 'box-family',  'price' => 65000,  'unit' => 'piece', 'featured' => true, 'blurb' => 'بوكس كبير فيه خمس أنواع مكسرات ولب، وزن إجمالي ٢ كيلو.'],
            ['name' => 'بوكس الضيافة', 'name_en' => 'Guest box', 'slug' => 'box-guest',   'price' => 48000,  'unit' => 'piece', 'blurb' => 'بوكس للضيافة: ثلاث أنواع مكسرات وفواكه مجففة، ١ كيلو.'],
            ['name' => 'بوكس VIP', 'name_en' => 'VIP box',     'slug' => 'box-vip',     'price' => 120000, 'unit' => 'piece', 'featured' => true, 'blurb' => 'علبة خشب بفستق ومكاديميا وبيكان وشوكولاتة، مع كارت إهداء.'],
            ['name' => 'بوكس ميكس', 'name_en' => 'Mix box',    'slug' => 'box-mix',     'price' => 55000,  'unit' => 'piece', 'blurb' => 'بوكس متنوع تختار محتوياته بنفسك وقت الطلب.'],
        ],
    ],
];
