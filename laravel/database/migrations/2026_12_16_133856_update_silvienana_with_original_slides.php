<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $slides = [
            [
                'title' => 'Programme SilvieNaNa',
                'description' => 'Les habitudes de bien-être au quotidien qui régulent notre métabolisme.',
            ],
            [
                'title' => 'AU RÉVEIL',
                'description' => "1. Méditation et gratitude\nPrière et lecture.\n\n2. Marche de 30 min à 1 h\nLuminothérapie\nBoire 500 mL à 1 L d’eau structurée\n\n3. ALPHA META et café ZenBru\n3 sachets d’ALPHA META et 1 sachet de café ZenBru.\n\nPour les hommes : 1 sachet d’ALPHA VMAX dans 500 ml d’eau pendant la marche.",
            ],
            [
                'title' => 'ALPHA META',
                'description' => "Tout au long de la journée\n10 h : 3 sachets\n13 h, avant repas : 3 sachets\n16 h : 3 sachets\n4 × 3 = 12 sachets par jour.\n\nRappel\nPrendre l’ALPHA META avec 300 à 500 mL d’eau tiède.",
            ],
            [
                'title' => 'RAPPELS QUOTIDIENS ET HEBDOMADAIRES',
                'description' => "Hydratation\nMatin\n500 mL d’eau tiède structurée.\n\nJournée\n3 L d’eau tiède structurée, à répartir.\n\nHydrothérapie\nPratiquer deux fois par semaine.\nPrendre l’ALPHA META avec 300 à 500 mL d’eau tiède.\nPenser à faire une cure de minéraux et de vitamines.\n\nObjectifs quotidiens\nAvoir un programme journalier avec des objectifs à atteindre.\n\nDétente\nUne fois par semaine, un moment avec des amis pour échanger, rire et relâcher la pression.",
            ],
            [
                'title' => 'LES PRODUITS DU PROGRAMME',
                'description' => "ALPHA META\nALPHA VMAX\nCafé ZenBru\nAlphaSpin Straw et gourde\nAlphaSpin Ultra\nTORCH R3100",
            ],
            [
                'title' => 'LUNDI',
                'description' => "REPAS 13H\nCrudités + œufs durs\n+ pastèque.\n\nCrudités\nLaitue, chou, tomates, avocats, oignons, carottes, concombres et fruits oléagineux.",
            ],
            [
                'title' => 'MARDI',
                'description' => "REPAS 13H\nPoisson grillé avec des légumes\n+ papaye.\n\nLégumes au choix\nCourges et citrouilles, pondu (feuilles de manioc), matembele (feuilles de patate douce), fumbwa (feuilles de Gnetum, dites koko ou okok), ngai-ngai, gombo, aubergine, amarante (bitekuteku), feuilles de courge (bishusa), lumba-lumba et bilolo.",
            ],
            [
                'title' => 'MERCREDI',
                'description' => "REPAS 13H\nBouillon de pommes de terre ou de patates douces avec des tripes, citrouille ou courge.\n\nAprès le bouillon\nJus de légumes et fruits\nCéleri, gingembre, concombre, ananas, jus de Lemon.",
            ],
            [
                'title' => 'JEUDI',
                'description' => "REPAS 13H\nCrudités + œufs durs\n+ papaye.\n\nCrudités\nLaitue, chou, tomates, avocats, oignons, carottes, concombres et fruits oléagineux.",
            ],
            [
                'title' => 'VENDREDI',
                'description' => "REPAS 13H\nPoulet grillé avec des légumes\n+ pastèque.\n\nLégumes au choix\nCourges et citrouilles, pondu (feuilles de manioc), matembele (feuilles de patate douce), fumbwa (feuilles de Gnetum, dites koko ou okok), ngai-ngai, gombo, aubergine, amarante (bitekuteku), feuilles de courge (bishusa), lumba-lumba et bilolo.",
            ],
            [
                'title' => 'SAMEDI',
                'description' => "REPAS 13H\nCrudités + œufs durs\n+ papaye.\n\nCrudités\nLaitue, chou, tomates, avocats, oignons, carottes, concombres et fruits oléagineux.",
            ],
            [
                'title' => 'DIMANCHE',
                'description' => "REPAS 13H\nRepas au choix\nPommes de terre, patates douces ou citrouille\n\nJus de légumes et fruits\nCéleri, gingembre, concombre, ananas, jus de Lemon.",
            ],
        ];

        $gallery = [
            ['image' => 'img/programmes/silvienana-slide-01.webp', 'alt' => 'Visuel original de la diapositive 1 : produits ALPHA META, ALPHA VMAX et Café ZenBru, fruits et légumes.'],
            ['image' => 'img/programmes/silvienana-slide-02.webp', 'alt' => 'Visuel original de la diapositive 2 : méditation, marche, produits AlphaSpin, ALPHA META et café ZenBru.'],
            ['image' => 'img/programmes/silvienana-slide-03.webp', 'alt' => 'Visuel original de la diapositive 3 : sachets et boîte ALPHA META.'],
            ['image' => 'img/programmes/silvienana-slide-04.webp', 'alt' => 'Visuel original de la diapositive 4 : encadrés sur l’hydratation, l’hydrothérapie, les objectifs quotidiens et la détente.'],
            ['image' => 'img/programmes/silvienana-slide-05.webp', 'alt' => 'Visuel original de la diapositive 5 : les six produits présentés dans le programme.'],
            ['image' => 'img/programmes/silvienana-slide-06.webp', 'alt' => 'Visuel original de la diapositive 6 : assiette de crudités, œufs durs, pastèque et fruits oléagineux.'],
            ['image' => 'img/programmes/silvienana-slide-07.webp', 'alt' => 'Visuel original de la diapositive 7 : poisson grillé, légumes et papaye.'],
            ['image' => 'img/programmes/silvienana-slide-08.webp', 'alt' => 'Visuel original de la diapositive 8 : bouillon, pommes de terre, courges et jus de légumes et fruits.'],
            ['image' => 'img/programmes/silvienana-slide-09.webp', 'alt' => 'Visuel original de la diapositive 9 : assiette de crudités, œufs durs, papaye et fruits oléagineux.'],
            ['image' => 'img/programmes/silvienana-slide-10.webp', 'alt' => 'Visuel original de la diapositive 10 : poulet grillé, légumes et pastèque.'],
            ['image' => 'img/programmes/silvienana-slide-11.webp', 'alt' => 'Visuel original de la diapositive 11 : assiette de crudités, œufs durs, papaye et fruits oléagineux.'],
            ['image' => 'img/programmes/silvienana-slide-12.webp', 'alt' => 'Visuel original de la diapositive 12 : repas composé de légumes, tubercules et poisson, avec un jus de légumes et fruits.'],
        ];

        $program = DB::table('wellness_programs')->where('slug', 'silvienana');
        if (! $program->exists()) {
            throw new RuntimeException('The SilvieNaNa wellness program must exist before its source slides can be added.');
        }

        $program->update([
            'summary' => 'Les habitudes de bien-être au quotidien qui régulent notre métabolisme.',
            'description' => 'Les habitudes de bien-être au quotidien qui régulent notre métabolisme.',
            'objectives' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'benefits' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'schedule' => json_encode($slides, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'recommendations' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'support_products' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'image' => 'img/programmes/silvienana-affiche.webp',
            'image_alt' => 'Affiche originale de couverture du programme SilvieNaNa de 28 jours.',
            'gallery' => json_encode($gallery, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    public function down(): void
    {
        DB::table('wellness_programs')->where('slug', 'silvienana')->update([
            'summary' => 'Un parcours de quatre semaines autour des habitudes quotidiennes, de l’organisation des repas et de l’activité physique.',
            'description' => 'Le support SilvieNaNa présente un parcours de 28 jours autour du jeûne intermittent, de l’organisation alimentaire, de l’hydratation et de gestes quotidiens de bien-être. Les repères alimentaires et de jeûne ci-dessous sont ceux du document transmis ; ils ne constituent pas des recommandations médicales personnalisées.',
            'objectives' => json_encode([
                'Découvrir les thèmes et le rythme proposés dans le support SilvieNaNa.',
                'Présenter une organisation hebdomadaire des repas et des habitudes quotidiennes.',
                'Échanger avec l’équipe sur le contenu et les précautions à connaître avant toute participation.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'benefits' => json_encode([
                'Le support annonce un objectif de mieux-être et de jeunesse.',
                'Il associe le jeûne intermittent à l’autophagie et à la régénération cellulaire ; ces affirmations ne sont pas vérifiées ici et ne garantissent aucun résultat.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'schedule' => json_encode([
                ['title' => 'Au réveil', 'description' => 'Le document propose un moment de méditation, de gratitude, de prière ou de lecture.'],
                ['title' => 'Le matin', 'description' => 'Le support suggère une marche de 30 minutes à 1 heure, à adapter à la condition physique de chacun.'],
                ['title' => 'Pendant la journée', 'description' => 'Le document aborde l’hydratation et des produits BZZWORLD ; vérifier toute utilisation avec un professionnel de santé et la notice.'],
                ['title' => 'Repas de 13 h', 'description' => 'Un exemple d’organisation des repas sur sept jours est présenté dans le support. Les choix alimentaires doivent être adaptés aux besoins et contre-indications de chacun.'],
                ['title' => 'Lundi — exemple de repas à 13 h', 'description' => 'Le support propose des crudités, des œufs durs et de la pastèque. Cet exemple n’est pas un conseil nutritionnel personnalisé.'],
                ['title' => 'Mardi — exemple de repas à 13 h', 'description' => 'Le support propose du poisson grillé, des légumes et de la papaye. Cet exemple n’est pas un conseil nutritionnel personnalisé.'],
                ['title' => 'Mercredi — exemple de repas à 13 h', 'description' => 'Le support propose un bouillon de pommes de terre ou de patates douces, avec des tripes, de la citrouille ou de la courge. Cet exemple n’est pas un conseil nutritionnel personnalisé.'],
                ['title' => 'Jeudi — exemple de repas à 13 h', 'description' => 'Le support propose des crudités, des œufs durs et de la papaye. Cet exemple n’est pas un conseil nutritionnel personnalisé.'],
                ['title' => 'Vendredi — exemple de repas à 13 h', 'description' => 'Le support propose du poulet grillé, des légumes et de la pastèque. Cet exemple n’est pas un conseil nutritionnel personnalisé.'],
                ['title' => 'Samedi — exemple de repas à 13 h', 'description' => 'Le support propose des crudités, des œufs durs et de la papaye. Cet exemple n’est pas un conseil nutritionnel personnalisé.'],
                ['title' => 'Dimanche — exemple de repas à 13 h', 'description' => 'Le support propose un repas au choix avec pommes de terre, patates douces ou citrouille, accompagné de légumes et de jus naturel. Cet exemple n’est pas un conseil nutritionnel personnalisé.'],
                ['title' => 'Le soir', 'description' => 'Le support décrit une fenêtre de jeûne. Sa durée et son adéquation doivent être évaluées avec un professionnel de santé avant toute mise en pratique.'],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'recommendations' => json_encode([
                'Le document évoque une fenêtre de jeûne de 16 à 18 heures et un repas par jour : ces pratiques ne conviennent pas à tout le monde et nécessitent un avis médical préalable.',
                'Le support mentionne trois litres d’eau par jour ; les besoins en eau varient selon les personnes, le climat et l’état de santé.',
                'Une activité physique de 30 minutes à 1 heure est suggérée uniquement si elle est adaptée à la personne.',
                'Le document propose des jus ou potages naturels si nécessaire et recommande d’éviter les viandes rouges.',
                'Le support évoque un moment de détente hebdomadaire et l’hydrothérapie deux fois par semaine ; vérifier les éventuelles contre-indications.',
                'L’affiche comporte aussi une indication de consommation d’Alpha Meta que nous ne reprenons pas comme mode d’emploi. Consultez la notice et un professionnel de santé avant toute prise.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'support_products' => json_encode([
                'Alpha Meta',
                'Alpha VMAX',
                'Café ZenBru',
                'AlphaSpin Straw et gourde',
                'AlphaSpin Ultra',
                'Torch R3100',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'image' => 'img/programmes/silvienana.jpg',
            'image_alt' => 'Affiche SilvieNaNa de 28 jours présentant le jeûne intermittent, les repas et Alpha Meta.',
            'gallery' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }
};
