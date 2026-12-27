@props(['url'])
{{-- Navy bar like the login page. No image: the check mark is plain text, so it survives blocked images.
     "inner-body" keeps the width in line with the content, also on phones (media query of the framework layout). --}}
<tr>
<td class="header" bgcolor="#102c40" align="center">
<table class="inner-body header-inner" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="header-cell">
<a href="{{ $url }}"><span class="header-check" aria-hidden="true">✓</span>&nbsp;{!! $slot !!}</a>
</td>
</tr>
</table>
</td>
</tr>
