<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wellness_programs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('slug', 120)->unique();
            $table->string('name', 180);
            $table->string('duration', 80);
            $table->string('summary', 500);
            $table->longText('description');
            $table->json('objectives');
            $table->json('benefits');
            $table->json('schedule');
            $table->json('recommendations');
            $table->json('support_products');
            $table->string('image', 255)->nullable();
            $table->string('image_alt', 255)->default('');
            $table->json('gallery');
            $table->boolean('published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now()->toDateTimeString();
        DB::table('wellness_programs')->insert([
            [
                'slug' => 'silvienana',
                'name' => 'Programme SilvieNaNa',
                'duration' => '28 jours',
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
                'published' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'alpha-vmax',
                'name' => 'Programme ALPHA VMAX',
                'duration' => '48 jours',
                'summary' => 'Un parcours de 48 jours présenté autour du bien-être masculin et organisé en trois étapes.',
                'description' => 'Le visuel fourni présente un parcours de 48 jours associé à ALPHA VMAX, réparti en trois étapes correspondant aux boîtes successives. Les fréquences ci-dessous retranscrivent le support reçu ; elles ne sont pas une recommandation de dosage d’E-Digit Shop.',
                'objectives' => json_encode([
                    'Présenter les trois étapes et le rythme figurant sur le visuel ALPHA VMAX.',
                    'Permettre de demander des informations sur le contenu, les précautions et la notice du produit.',
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'benefits' => json_encode([
                    'Le programme est présenté sur le support comme associé au bien-être masculin.',
                    'Aucun résultat médical ou de fertilité n’est garanti par E-Digit Shop.',
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'schedule' => json_encode([
                    ['title' => 'Première boîte', 'description' => 'Le visuel fourni indique un sachet par jour. Vérifier la notice et demander conseil à un professionnel de santé avant utilisation.'],
                    ['title' => 'Deuxième boîte', 'description' => 'Le visuel fourni indique un sachet tous les deux jours. Vérifier la notice et demander conseil à un professionnel de santé avant utilisation.'],
                    ['title' => 'Troisième boîte', 'description' => 'Le visuel fourni indique un sachet tous les trois jours. Vérifier la notice et demander conseil à un professionnel de santé avant utilisation.'],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'recommendations' => json_encode([
                    'Les fréquences sont transcrites du visuel transmis, sans validation indépendante par E-Digit Shop.',
                    'Demander conseil à un professionnel de santé avant de prendre un complément, notamment en cas de traitement ou de problème de santé.',
                    'Ne pas dépasser les indications de la notice officielle du produit.',
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'support_products' => json_encode(['ALPHA VMAX'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'image' => 'img/programmes/alpha-vmax.jpg',
                'image_alt' => 'Affiche ALPHA VMAX avec un homme en extérieur, le produit et les trois étapes décrites dans le support.',
                'gallery' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'published' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'alpha-meta',
                'name' => 'ALPHA META — L’étincelle de la vie',
                'duration' => '28 jours',
                'summary' => 'Un parcours présenté sur quatre semaines, accompagné d’un support consacré à ALPHA META pour adultes.',
                'description' => 'Le support commercial ALPHA META décrit un programme de 28 jours pour adultes. Il met en avant des bénéfices liés à l’énergie, à la peau et à l’efficacité au travail, ainsi que d’autres effets annoncés. Ces affirmations proviennent du support transmis, ne sont pas vérifiées par E-Digit Shop et ne doivent pas être interprétées comme des effets établis, une prévention ou un traitement.',
                'objectives' => json_encode([
                    'Présenter les thèmes, les quatre semaines et les supports du programme ALPHA META.',
                    'Expliquer quelles affirmations sont rapportées par le visuel, sans les présenter comme des effets prouvés.',
                    'Inviter à vérifier la compatibilité du programme avec un professionnel de santé avant toute utilisation.',
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'benefits' => json_encode([
                    'Le support annonce le maintien de l’énergie et la réduction de la fatigue.',
                    'Le support annonce une action sur la réparation et la beauté de la peau.',
                    'Le support annonce une amélioration de l’efficacité au travail.',
                    'Bénéfice annoncé 1 : détoxification et restauration du métabolisme.',
                    'Bénéfice annoncé 2 : régulation des hormones.',
                    'Bénéfice annoncé 3 : régulation de l’inflammation.',
                    'Bénéfice annoncé 4 : équilibre de la glycémie.',
                    'Bénéfice annoncé 5 : affirmation relative à la prévention de la ménopause et de l’andropause précoces.',
                    'Bénéfice annoncé 6 : restauration du poids présenté comme idéal.',
                    'Bénéfice annoncé 7 : amélioration de la santé cardiovasculaire.',
                    'Bénéfice annoncé 8 : stimulation et régulation de l’immunité.',
                    'Bénéfice annoncé 9 : rajeunissement.',
                    'Ces éléments sont des affirmations commerciales du support et ne constituent ni un avis médical ni une garantie de résultat.',
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'schedule' => json_encode([
                    ['title' => 'Jours 1 à 3', 'description' => 'Le support décrit une première phase avec complément et adaptation alimentaire. Les quantités, la fréquence et l’absence de repas indiquées dans le document nécessitent impérativement l’avis préalable d’un professionnel de santé ; elles ne sont pas une consigne d’E-Digit Shop.'],
                    ['title' => 'Jours 4 à 7', 'description' => 'Le support décrit une deuxième phase avec complément et un repas diététique. Toute fréquence de prise ou restriction alimentaire doit être vérifiée avant de commencer.'],
                    ['title' => 'Semaines 2 à 4', 'description' => 'Le document indique que les phases sont répétées pendant les semaines suivantes. Ne pas suivre ce protocole sans validation médicale personnalisée.'],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'recommendations' => json_encode([
                    'Le support annonce dix boîtes pour 28 jours ; confirmer le contenu et les indications avec le vendeur et la notice officielle.',
                    'Les restrictions alimentaires et fréquences de prise du document ne sont pas des recommandations médicales d’E-Digit Shop.',
                    'Demander l’avis d’un médecin ou d’un pharmacien avant toute utilisation, en particulier en cas de maladie, de traitement, de grossesse ou d’allaitement.',
                    'Ne pas interrompre un traitement médical et ne pas remplacer un avis ou un soin médical par ce programme.',
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'support_products' => json_encode(['ALPHA META'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'image' => 'img/programmes/alpha-meta.jpg',
                'image_alt' => 'Affiche ALPHA META pour adultes présentant trois bénéfices annoncés et un parcours de 28 jours.',
                'gallery' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'published' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('wellness_programs');
    }
};
