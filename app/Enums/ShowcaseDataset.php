<?php

namespace App\Enums;

/**
 * Fictional demo datasets of database/data/showcase (value = JSON basename). Read at runtime only in the showcase
 * environments (local, demo), never inserted into module tables and never marked up as JSON-LD (ADR P3-D).
 */
enum ShowcaseDataset: string
{
    case Events = 'events';
    case Initiatives = 'initiatives';
    case Projects = 'projects';
    case News = 'news';
    case ImpactStories = 'impact-stories';
    case Partners = 'partners';
    case Agreements = 'agreements';
    case Talents = 'talents';
    case Testimonials = 'testimonials';
    case MediaMentions = 'media-mentions';

    public function path(): string
    {
        return database_path('data/showcase/'.$this->value.'.json');
    }
}
