{{--
    Panel brand logo (Panel::brandLogo() and darkModeBrandLogo()): the logo and the platform's short name.
    Data: $src (uploaded logo URL or null for the bundled one), $plate (bool), $name (string).
--}}
<x-brand.logo :src="$src" :plate="$plate" :name="$name" />
