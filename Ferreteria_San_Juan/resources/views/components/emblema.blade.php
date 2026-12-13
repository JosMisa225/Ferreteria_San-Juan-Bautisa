@props(['tamano' => 'size-12'])
{{--
    Emblema SJB (el hexágono) recortado del logo de fondo azul (public/img/logo-azul.webp) con CSS:
    la imagen se agranda y se corre para que solo se vea el hexágono. El fondo (bg-logo) es el
    mismo azul del logo, así el recorte no deja borde.
--}}
<span {{ $attributes->class([$tamano, 'block shrink-0 overflow-hidden rounded-lg bg-logo']) }} aria-hidden="true">
    <img src="{{ asset('img/logo-azul.webp') }}" alt="" class="block" style="width: 193%; max-width: none; margin-left: -46.5%; margin-top: -21%;">
</span>
