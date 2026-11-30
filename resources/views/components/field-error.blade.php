@props(['name', 'bag' => 'default'])
@error($name, $bag)
    <div class="invalid-feedback server d-block">{{ $message }}</div>
@enderror
