@props(['pdf' => null, 'excel' => null])
<div class="btn-group btn-group-sm khong-in">
    @if ($pdf)<a href="{{ $pdf }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-filetype-pdf me-1"></i>PDF</a>@endif
    @if ($excel)<a href="{{ $excel }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>@endif
</div>
