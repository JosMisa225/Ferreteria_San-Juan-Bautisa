@props(['tamano' => 'size-12'])
{{--
    Emblema SJB recortado del logo completo (public/img/logo.webp) con CSS:
    la imagen se agranda y se corre para que solo se vea el hexágono.
--}}
<span {{ $attributes->class([$tamano, 'block shrink-0 overflow-hidden rounded-lg bg-white']) }} aria-hidden="true">
    <img src="{{ asset('img/logo.webp') }}" alt="" class="block" style="width: 196%; max-width: none; margin-left: -47%; margin-top: -24%;">
</span>
