{{-- AMÉ en el <head> del panel (Spec 003): CSS en línea, sin petición extra en cada pantalla. --}}
@php($css = base_path('packages/Ame/Theme/src/Resources/assets/css/'))
<style data-ame="admin">{!! file_get_contents($css.'ame-admin.css') !!}</style>
{{-- D6: solo para roles sin todos los permisos (Filo). Sebastian ("all") conserva todo Bagisto (RF-05). --}}
@if (auth()->guard('admin')->user()?->role?->permission_type !== 'all')
<style data-ame="filo">{!! file_get_contents($css.'ame-admin-filo.css') !!}</style>
@endif
