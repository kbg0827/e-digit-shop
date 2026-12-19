<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $source = require resource_path('views/data/silvienana.php');

        $program = DB::table('wellness_programs')->where('slug', 'silvienana');
        $current = $program->first();
        if (! $current) {
            throw new RuntimeException('The SilvieNaNa wellness program must exist before its source slides can be added.');
        }

        if ($current->updated_at !== $current->created_at) {
            if ($current->image === 'img/programmes/silvienana.jpg') {
                $program->update([
                    'image' => 'img/programmes/silvienana-affiche.webp',
                    'image_alt' => 'Affiche originale de couverture du programme SilvieNaNa de 28 jours.',
                ]);
            }

            return;
        }

        $program->update([
            'summary' => 'Les habitudes de bien-être au quotidien qui régulent notre métabolisme.',
            'description' => 'Les habitudes de bien-être au quotidien qui régulent notre métabolisme.',
            'objectives' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'benefits' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'schedule' => json_encode($source['slides'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'recommendations' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'support_products' => json_encode([], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'image' => 'img/programmes/silvienana-affiche.webp',
            'image_alt' => 'Affiche originale de couverture du programme SilvieNaNa de 28 jours.',
            'gallery' => json_encode($source['gallery'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    public function down(): void
    {
        $program = DB::table('wellness_programs')->where('slug', 'silvienana');
        $current = $program->first();
        if (! $current || $current->image !== 'img/programmes/silvienana-affiche.webp') {
            return;
        }

        $source = require resource_path('views/data/silvienana.php');
        if (json_decode($current->schedule, true) != $source['slides'] || json_decode($current->gallery, true) != $source['gallery'] || $current->description !== 'Les habitudes de bien-être au quotidien qui régulent notre métabolisme.' || $current->summary !== $current->description || $current->benefits !== '[]' || $current->objectives !== '[]' || $current->recommendations !== '[]' || $current->support_products !== '[]') {
            $program->update([
                'image' => 'img/programmes/silvienana.jpg',
                'image_alt' => 'Affiche du programme SilvieNaNa de 28 jours.',
            ]);

            return;
        }

        $program->update([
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
