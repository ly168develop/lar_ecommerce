@if (session('status'))
    <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
@endif
