<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MotoDetail extends Model
{
    protected $table = 'moto_details';

    protected $fillable = [
        'variant_id',
        'tagline',
        'presentation_text',
        'display_price',
        'badge_label',
        'permit_label',
        'colors',
        'cylindree',
        'puissance',
        'couple',
        'poids',
        'highlights',
        'enable_financing',
        'financing_title',
        'financing_subtitle',
        'financing_monthly_price',
        'financing_duration',
        'financing_note',
        'hero_image',
        'gallery_images',
        'video_url',
        'video_file',
        'manual_pdf',
        'detail_sections',
        'specs',
    ];

    protected $casts = [
        'colors'           => 'array',
        'highlights'       => 'array',
        'enable_financing' => 'boolean',
        'gallery_images'   => 'array',
        'detail_sections'  => 'array',
        'specs'            => 'array',
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Default structure for the 6 "Dans le détail" sections.
     */
    public static function defaultDetailSections(): array
    {
        return [
            ['title' => 'Motorisation', 'description' => '', 'image' => null],
            ['title' => 'Tableau de bord & électronique embarquée', 'description' => '', 'image' => null],
            ['title' => 'Design', 'description' => '', 'image' => null],
            ['title' => 'Châssis & partie cycle', 'description' => '', 'image' => null],
            ['title' => 'Freinage', 'description' => '', 'image' => null],
            ['title' => 'Ergonomie', 'description' => '', 'image' => null],
        ];
    }

    /**
     * Default structure for the categorized technical specifications.
     */
    public static function defaultSpecs(): array
    {
        return [
            'moteur' => [
                ['label' => 'Moteur', 'value' => ''],
                ['label' => 'Cylindrée', 'value' => ''],
                ['label' => 'Puissance maxi', 'value' => ''],
                ['label' => 'Couple maxi', 'value' => ''],
                ['label' => 'Alésage x course', 'value' => ''],
                ['label' => 'Refroidissement', 'value' => ''],
                ['label' => 'Alimentation', 'value' => ''],
                ['label' => 'Démarrage', 'value' => ''],
                ['label' => 'Embrayage', 'value' => ''],
                ['label' => 'Transmission', 'value' => ''],
                ['label' => 'Homologation', 'value' => ''],
            ],
            'partie_cycle' => [
                ['label' => 'Cadre', 'value' => ''],
                ['label' => 'Suspension avant', 'value' => ''],
                ['label' => 'Suspension arrière', 'value' => ''],
                ['label' => 'Pneu avant', 'value' => ''],
                ['label' => 'Pneu arrière', 'value' => ''],
                ['label' => 'Frein avant', 'value' => ''],
                ['label' => 'Frein arrière', 'value' => ''],
            ],
            'dimensions' => [
                ['label' => 'Longueur x largeur x hauteur', 'value' => ''],
                ['label' => 'Empattement', 'value' => ''],
                ['label' => 'Hauteur de selle', 'value' => ''],
                ['label' => 'Garde au sol', 'value' => ''],
                ['label' => 'Poids tous pleins faits', 'value' => ''],
                ['label' => 'Capacité réservoir', 'value' => ''],
            ],
            'equipements' => [
                ['label' => 'Connectiques', 'value' => ''],
                ['label' => 'Feux', 'value' => ''],
                ['label' => 'Écran', 'value' => ''],
                ['label' => 'Modes de conduite', 'value' => ''],
                ['label' => 'Aide à la conduite', 'value' => ''],
                ['label' => 'Connectivité', 'value' => ''],
            ],
        ];
    }
}
