<?php
declare(strict_types=1);

/**
 * Langue de la question, pour répondre dans la même : français, anglais, arabe,
 * darija en lettres arabes (« dar ») ou en lettres latines (« daz » : bghit, chhal, 9ftan).
 */
function assistant_question_language(string $question, string $pageLanguage): string
{
    $plain = assistant_plain($question);
    if (preg_match('/\p{Arabic}/u', $plain) === 1) {
        return preg_match('/بغي|بغا|شحال|فين|واش|كاين|ديال|عافاك|لاباس|بزاف|نقدر|خاصني|دابا|شنو|شكون|علاش|كيفاش|طوموبيل|طونوبيل|طاكسي|ماكلة|ناكل|كنقلب|قلب|نكري|نخلص|مزيان|غادي|هاد |فابور|كيداير/u', $plain) === 1 ? 'dar' : 'ar';
    }
    $words = preg_split('/[^\p{L}\p{N}\']+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $count = static fn(string $list): int => count(array_intersect($words, explode(' ', $list)));
    $darija = $count('bghit bghina bghiti bghito bgha chhal ch7al bch7al bchhal chhel fin finkayn fayn wach wash kayn kayna kaynin dyal dial labas salam slm salamo salamou chno chnou achno kifach kifash mzyan mezyan bzaf bezzaf nakol naklo makla lmakla tomobil tomobila tonobil tonobila nkri nekri kra lkra nkhelles nkhles daba lyoum ghda ghedda chokran choukran afak 3afak smahli khoya kan9elleb kanqelleb casa lcasa kaza rkhis rkhisa ghali tswira 9ftan hanout blassa f fchi chi hadi hada mdina wahed ndir nhjez merhba chkoun 3lach bslama kidayr kidayra cv ana hna men mn w')
        + 2 * $count('bghit bghina bghiti chhal ch7al bch7al bchhal wach wash kayn kayna chno chnou kifach makla nakol tomobil tonobil tomobila nkri slm salam labas dyal bzaf chkoun kidayr bslama')
        + 2 * preg_match('/\b\p{L}*(?:\p{L}[379]\p{L}|\b[379]\p{L}{3})\p{L}*\b/u', $plain);
    $english = $count('the hello hi hey good morning evening what where how much many is are for want need looking price prices cheap cheapest book booking rent can i you my me thanks thank which near eat food find who when does do your in with a an of to and car wedding tour help please open bye have show weather tell') - ($words === ['a'] ? 1 : 0);
    $french = $count('le la les l un une des du de je tu vous nous est sont que qui quel quelle quels quelles combien ou pour bonjour bonsoir salut coucou merci prix moins cher dans sur avec mon ma mes voiture chercher cherche veux voudrais comment et en au aux a pas ouvrir reserver louer manger c\'est qu\'est heure plat aide ca va');
    $best = max($darija, $english, $french);
    if ($best === 0) return $pageLanguage;
    if ($darija === $best && $darija >= 2) return 'daz';
    if ($english === $best && $french < $best) return 'en';
    if ($french === $best && $english < $best) return 'fr';
    return $pageLanguage;
}

/** Remplace les mots darija, arabes et anglais du voyage et du site par les mots français que la recherche connaît. */
function assistant_to_french(string $question, string $language): string
{
    if ($language === 'fr') return $question;
    if ($language === 'ar' || $language === 'dar') {
        $stems = ['سيار|طوموبيل|طونوبيل' => 'voiture', 'قفطان|قفاطن' => 'caftan', 'تكشيط' => 'takchita', 'حمام' => 'hammam', 'مساج|تدليك' => 'massage', 'ماكل|ناكل|مأكول|مطعم|مطاعم|آكل' => 'manger', 'كسكس' => 'couscous', 'طاجين' => 'tajine', 'بسطيل' => 'pastilla', 'حرير[ةه]' => 'harira',
            'عرس|زواج|أعراس' => 'mariage', 'طباخ|شاف' => 'chef', 'صحراء?|صحرا' => 'desert', 'رحل|خرج[ةه]|جول[ةه]' => 'excursion', 'تصوير|مصور|تصاور' => 'photographe', 'حلوي|حلوى' => 'patisserie', 'مطار' => 'aeroport', 'سائق|شيفور' => 'chauffeur', 'دراج|بيكال' => 'velo', 'سكوتر|موطور' => 'scooter',
            'اجتماع|قاع[ةه]' => 'salle', 'رخيص|الرخا' => 'pas cher', 'فاخر|غالي' => 'plus cher', 'شحال|بكم|ثمن|سعر|أسعار' => 'combien', 'عنوان' => 'adresse', 'أوقات|مفتوح|محلول' => 'horaire', 'نخلص|أداء|دفع|كنخلص' => 'paiement', 'نلغي|إلغاء|الغاء|ألغي' => 'annuler',
            'نحجز|أحجز|احجز|حجز' => 'reserver', 'كيف' => 'comment', 'وثائق|وراق|أوراق' => 'documents', 'مقاول|شرك[ةه]|مشروع' => 'entreprise', 'نكري|كراء|أكتري' => 'louer', 'ندير|نفتح|أنشئ|إنشاء' => 'creer', 'حساب' => 'compte', 'خدم[ةه]|خدمات' => 'services', 'مدن|المدينات' => 'villes'];
        foreach ($stems as $stem => $french) $question = (string)preg_replace('/[\p{Arabic}]*(?:' . $stem . ')[\p{Arabic}]*/u', ' ' . $french . ' ', $question);
        return $question;
    }
    $words = $language === 'en'
        ? ['eat' => 'manger', 'lunch' => 'manger', 'kaftan' => 'caftan', 'kaftans' => 'caftan', 'rent' => 'louer', 'hire' => 'louer', 'photographer' => 'photographe', 'bakery' => 'patisserie', 'cakes' => 'gateau', 'cook' => 'chef', 'driver' => 'chauffeur', 'drivers' => 'chauffeur', 'bicycle' => 'velo', 'bikes' => 'velo', 'camel' => 'desert', 'tour' => 'excursion', 'tours' => 'excursion', 'trips' => 'excursion', 'cars' => 'voiture', 'dishes' => 'plat', 'dish' => 'plat', 'cheapest' => 'moins cher', 'payment' => 'paiement', 'paying' => 'paiement', 'company' => 'entreprise', 'my' => '', 'documents' => 'documents', 'hours' => 'horaire', 'caterer' => 'traiteur']
        : ['tomobil' => 'voiture', 'tomobila' => 'voiture', 'tonobil' => 'voiture', 'tonobila' => 'voiture', 'tomobilat' => 'voiture', 'siyara' => 'voiture', '9ftan' => 'caftan', 'l9ftan' => 'caftan', 'qaftan' => 'caftan', 'kaftan' => 'caftan', '9eftan' => 'caftan', '9fatn' => 'caftan', '7mam' => 'hammam', '7emmam' => 'hammam', '7ammam' => 'hammam', 'lhammam' => 'hammam', 'l7mam' => 'hammam',
            'makla' => 'manger', 'lmakla' => 'manger', 'nakol' => 'manger', 'nakl' => 'manger', 'naklo' => 'manger', 'na2kol' => 'manger', 'nakoul' => 'manger', 'kskso' => 'couscous', 'seksou' => 'couscous', 'ksksou' => 'couscous', 'couscous' => 'couscous', 'tajin' => 'tajine', 'tagine' => 'tajine', 'bastilla' => 'pastilla', 'bestila' => 'pastilla',
            '3ers' => 'mariage', 'l3ers' => 'mariage', '3rs' => 'mariage', 'l3rs' => 'mariage', 'zwaj' => 'mariage', 'tbakh' => 'chef', 'tebbakh' => 'chef', 'tebbakha' => 'chef', 'sa7ra' => 'desert', 'sahra' => 'desert', 's7ra' => 'desert', 'kherja' => 'excursion', 'khrja' => 'excursion', 'ri7la' => 'excursion', 'tswira' => 'photo', 'tsawer' => 'photo', 'taswir' => 'photographe',
            'halwa' => 'patisserie', '7elwa' => 'patisserie', '7lwa' => 'patisserie', 'gato' => 'gateau', 'mtar' => 'aeroport', 'matar' => 'aeroport', 'lmatar' => 'aeroport', 'chifour' => 'chauffeur', 'chiffour' => 'chauffeur', 'bichklita' => 'velo', 'bisklita' => 'velo', 'pikala' => 'velo', 'motor' => 'scooter',
            'rkhis' => 'pas cher', 'rkhisa' => 'pas cher', 'rkhas' => 'pas cher', 'r5is' => 'pas cher', 'ghali' => 'plus cher', 'chhal' => 'combien', 'ch7al' => 'combien', 'bch7al' => 'combien', 'bchhal' => 'combien', 'chhel' => 'combien', 'taman' => '', 'ttaman' => '', 'l3onwan' => 'adresse', '3onwan' => 'adresse', 'm7loul' => 'horaire', 'mhloul' => 'horaire', 'lw9at' => 'horaire',
            'nkhelles' => 'paiement', 'nkhles' => 'paiement', 'nkhelless' => 'paiement', 'khlas' => 'paiement', 'lkhlas' => 'paiement', 'nlghi' => 'annuler', 'nel4i' => 'annuler', 'nannuler' => 'annuler', 'nannuli' => 'annuler', 'n7jez' => 'reserver', 'nhjez' => 'reserver', 'n7jz' => 'reserver', 'nreservi' => 'reserver', 'ncommandi' => 'commander', 'ntlob' => 'commander', 'kifach' => 'comment', 'kifash' => 'comment',
            'wra9' => 'documents', 'lwra9' => 'documents', 'charika' => 'entreprise', 'mochrou3' => 'entreprise', 'machrou3' => 'entreprise', 'mo9awala' => 'entreprise', 'nkri' => 'louer', 'nekri' => 'louer', 'kra' => 'louer', 'lkra' => 'louer', 'ndir' => 'creer', 'ne7el' => 'creer', 'n7el' => 'creer', 'khadamat' => 'services', 'lkhadamat' => 'services', 'khdma' => 'services', 'mdoun' => 'villes', 'lmodon' => 'villes',
            'casa' => 'casablanca', 'fcasa' => 'casablanca', 'lcasa' => 'casablanca', 'kaza' => 'casablanca', 'mrakch' => 'marrakech', 'fmrakch' => 'marrakech', 'merrakech' => 'marrakech', 'kech' => 'marrakech', 'frabat' => 'rabat', 'rbat' => 'rabat', 'tanja' => 'tanger', 'ftanja' => 'tanger', 'ffes' => 'fes', 'fas' => 'fes',
            'bghit' => '', 'bghina' => '', 'bghiti' => '', 'chi' => '', 'wahed' => '', 'wahd' => '', 'fin' => '', 'wach' => '', 'wash' => '', 'kayn' => '', 'kayna' => '', 'kaynin' => '', 'dyal' => '', 'dial' => '', '3afak' => '', 'afak' => '', 'bzaf' => '', 'mzyan' => '', 'mezyan' => '', 'mzyana' => '', 'daba' => '', 'ana' => '', 'n9der' => '', '3ndkom' => '', '3andkom' => '', 'hna' => '', 'salam' => '', 'slm' => '', 'labas' => '', 'khoya' => '', 'lyoum' => '', 'chno' => '', 'chnou' => '', 'ghda' => ''];
    return trim((string)preg_replace_callback('/[\p{L}\p{N}]+/u', static fn(array $m): string => $words[assistant_plain($m[0])] ?? $m[0], $question));
}

/** Salutation, remerciement, au revoir, « qui es-tu » : une courte réponse naturelle, ou null. */
function assistant_small_talk(string $plain): ?string
{
    $plain = trim((string)preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $plain));
    $plain = (string)preg_replace('/\s+/u', ' ', $plain);
    $hello = 'bonjour|bonsoir|salut|slt|coucou|cc|bjr|bsr|salam|slm|salamo?u? ?3likom|salam alikoum|salam aleykoum|salam 3likom|salam 3alaykom|assalamu alaikum|hello|hi|hey|yo|good (?:morning|evening|afternoon)|السلام عليكم|سلام عليكم|السلام|سلام|مرحبا|اهلا|أهلا|صباح الخير|مساء الخير|sba7 lkhir|merhba|ahlan';
    $how = 'ca va|cv|comment ca va|comment vas tu|comment allez vous|tu vas bien|how are you|labas|labas 3lik|la bas|kidayr|kidayra|ki dayr|لاباس|كيداير|كي داير|كيف حالك|كيف الحال|كيف الأحوال';
    if (preg_match('/\A(?:(?:' . $hello . ') ?)*(?:' . $how . ')(?: (?:' . $how . '|toi|vous|et toi|et vous|khoya|bien))*\z/u', $plain) === 1) return t('Ça va bien, merci ! Comment puis-je vous aider ?');
    if (preg_match('/\A(?:' . $hello . ')(?: (?:' . $hello . '|a tous|tout le monde|synkra|khoya|khti|there|toi|vous|monsieur|madame|و رحمة الله|ورحمة الله(?: وبركاته)?))*\z/u', $plain) === 1) {
        $ways = ['Salut ! Que cherchez-vous aujourd’hui ?', 'Bonjour ! Je vous écoute.', 'Bonjour ! Dites-moi ce que vous cherchez : un plat, une voiture, un caftan, un hammam, une excursion… et votre ville.'];
        return t($ways[array_rand($ways)]);
    }
    if (preg_match('/\A(?:ok |d accord |super |parfait |bien )?(?:merci|thanks|thank you|thx|shukran|chokran|choukran|شكرا|متشكر|بارك الله)\b/u', $plain) === 1) return t('Avec plaisir ! Vous avez une autre question sur nos services ?');
    if (preg_match('/\A(?:au revoir|bye|goodbye|a bientot|bonne (?:journee|soiree|nuit)|bslama|m3a salama|بسلامة|مع السلامة|وداعا)/u', $plain) === 1) return t('Au revoir et à bientôt sur SYNKRA !');
    if (preg_match('/(?:qui|tu) es.tu|t es qui|qui etes vous|tu es qui|who are you|what are you|chkoun nta|chkoun nti|من أنت|من انت|شكون نتا|شكون انت|que (?:peux|sais).tu faire|what can you do|\A(?:aide|aidez)(?:.moi)?\z|\Ahelp(?: me)?\z|\Asos\z|\A3awn?ni\z|\Aساعدني\z/u', $plain) === 1) return t('Je suis l’assistant de SYNKRA. Je vous aide à trouver un service au Maroc, son prix et sa ville, et à utiliser le site.');
    return null;
}

/** Sujet sans rapport avec la plateforme : sport, météo, politique, devoirs… */
function assistant_is_off_topic(string $plain): bool
{
    $other = '\bmatch\w*|\blmatch\b|football|\bfoot\b|\bfoot-?ball|basket|\bcan 20|coupe du monde|world cup|\bligue\b|\bfifa\b|\braja\b|\bwydad\b|\bwac\b|barca|barcelone|real madrid|messi|ronaldo|hakimi|joueur|score|kora\b|lkora|meteo|weather|il (?:va )?pleu|temperature|\brain\b|chta\b|president|politi|election|ministre|\bguerre|\bwar\b|\broi\b|\bking\b|actualite|\bnews\b|bourse|bitcoin|crypto|devoir|homework|exercice|equation|mathemat|\bmath|calcule|python|javascript|programm(?:e|er|ing) (?:un|en|in)|\bcode (?:en|php|c)\b|capitale|capital of|histoire de|poeme|\bpoem|blague|\bjoke|chanson|\bsong|musique|\bfilm|\bmovie|netflix|horoscope|priere|ramadan 20|adan|traduis|translate|religion|medicament|\bjeu video|playstation|date de naissance'
        . '|مباراة|ماتش|كرة|الكورة|طقس|الجو|الشتا|رئيس|ملك|سياسة|انتخاب|حرب|أخبار|رياضيات|تمرين|عاصمة|نكتة|أغنية|فيلم|صلاة|أذان|ترجم|منتخب|لاعب';
    if (preg_match('/' . $other . '/u', $plain) !== 1) return false;
    // « louer une voiture pour aller au match » reste une question pour nous.
    return preg_match('/voiture|louer|reserv|manger|restaurant|hammam|caftan|chauffeur|excursion|traiteur|commander|salle|couscous|tajine|photographe|velo|scooter|patisserie|entreprise|livraison/u', $plain) !== 1;
}

/** @return array{text:string,links:list<array{0:string,1:string}>,sure:bool,off:bool} */
function assistant_off_topic(): array
{
    return ['text' => t('Ce sujet n’est pas sur SYNKRA, je ne peux donc pas y répondre. Posez-moi plutôt une question sur ce qui existe ici : restaurants, voitures, caftans, hammams, excursions, salles…')
        . "\n" . t('Par exemple : « Où manger un couscous à Fès ? » ou « Combien coûte un caftan ? »'), 'links' => [[t('Tous les services'), route('services.index')]], 'sure' => true, 'off' => true];
}
