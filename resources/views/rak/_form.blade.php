@if ($errors->any())
    <div class="alert alert-error">
        <strong>Periksa kembali isian berikut:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form class="panel form" action="{{ $rak ? route('rak.update', $rak) : route('rak.store') }}" method="POST">
    @csrf
    @if ($rak)
        @method('PUT')
    @endif

    <p class="field">
        <label for="nama_rak">Nama rak</label>
        <input id="nama_rak" type="text" name="nama_rak" maxlength="120" value="{{ old('nama_rak', $rak->nama_rak ?? '') }}" required>
    </p>
    <p class="field">
        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="500">{{ old('deskripsi', $rak->deskripsi ?? '') }}</textarea>
    </p>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('rak.index') }}" class="btn btn-ghost">Batal</a>
    </div>
</form>
