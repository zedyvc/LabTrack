{{-- Keeps the chosen "Rows per page" when a search or filter form is submitted. --}}
@if (in_array((int) request('per_page'), \App\Support\PerPage::OPTIONS, true))<input type="hidden" name="per_page" value="{{ (int) request('per_page') }}">@endif
