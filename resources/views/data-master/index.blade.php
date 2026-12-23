@extends('layouts.app')

@section('title', $config['title'])
@section('heading', 'Data '.$config['title'])

@section('content')

<div class="row">

    {{-- FORM TAMBAH --}}
    <div class="col-lg-4">

        <x-card :title="'Tambah '.$config['title']">

            <form method="POST"
                  action="{{ route('master.'.$resource.'.store') }}">

                @csrf

                @foreach($config['fields'] as $name => $label)

                    <div class="mb-3">

                        <label class="form-label">
                            {{ $label }}
                        </label>

                        {{-- Pilihan Satuan / Role --}}
                        @if($name === 'idsatuan' || $name === 'idrole')

                            <select class="form-select"
                                    name="{{ $name }}"
                                    required>

                                <option value="">Pilih</option>

                                @foreach($lookups as $option)

                                    <option
                                        value="{{ $name === 'idsatuan' ? $option->idsatuan : $option->idrole }}"
                                        @selected(old($name) == ($name === 'idsatuan' ? $option->idsatuan : $option->idrole))
                                    >

                                        {{ $name === 'idsatuan' ? $option->nama_satuan : $option->nama_role }}

                                    </option>

                                @endforeach

                            </select>

                        {{-- Pilihan Jenis Barang --}}
                        @elseif($name === 'jenis')

                            <select class="form-select"
                                    name="jenis"
                                    required>

                                @foreach(['S'=>'Skincare', 'M'=>'Make-up', 'B'=>'Body Care', 'H'=>'Hair Care'] as $code => $optionLabel)

                                    <option value="{{ $code }}"
                                        @selected(old('jenis') === $code)>

                                        {{ $optionLabel }}

                                    </option>

                                @endforeach

                            </select>

                        {{-- Pilihan Badan Hukum --}}
                        @elseif($name === 'badan_hukum')

                            <select class="form-select"
                                    name="badan_hukum"
                                    required>

                                @foreach(['P'=>'PT', 'C'=>'CV', 'U'=>'UD', 'N'=>'Non Badan Hukum'] as $code => $optionLabel)

                                    <option value="{{ $code }}"
                                        @selected(old('badan_hukum') === $code)>

                                        {{ $optionLabel }}

                                    </option>

                                @endforeach

                            </select>

                        {{-- Input Lainnya --}}
                        @else

                            <input
                                class="form-control"
                                name="{{ $name }}"
                                type="{{ $name === 'password' ? 'password' : ($name === 'persen' ? 'number' : 'text') }}"
                                value="{{ $name === 'password' ? '' : old($name) }}"
                                maxlength="{{ $name === 'nama_vendor' ? 100 : ($name === 'nama_role' ? 100 : 255) }}"

                                @if($name === 'persen')
                                    min="0"
                                    max="100"
                                    step="0.01"
                                @endif

                                required
                            >

                        @endif

                    </div>

                @endforeach

                <button type="submit" class="btn btn-primary">
                    Simpan
                </button>

            </form>

        </x-card>

    </div>


    {{-- DAFTAR DATA --}}
    <div class="col-lg-8">

        <x-card :title="'Daftar '.$config['title']">

            <div class="table-responsive">

                <table class="table table-hover">

                    <thead>

                        <tr>

                            @if(count($rows) > 0)

                                @foreach(array_keys((array) $rows[0]) as $column)

                                    <th>
                                        {{ str_replace('_', ' ', $column) }}
                                    </th>

                                @endforeach

                            @endif

                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($rows as $row)

                            <tr>

                                {{-- DATA TABEL --}}
                                @foreach((array) $row as $column => $value)

                                    <td>

                                        @if($column === 'status' && $resource === 'margin')

                                            @if((int) $value === 1)

                                                <span class="badge bg-success">
                                                    Aktif
                                                </span>

                                            @else

                                                <span class="badge bg-secondary">
                                                    Nonaktif
                                                </span>

                                            @endif

                                        @else

                                            {{ $value }}

                                        @endif

                                    </td>

                                @endforeach


                                {{-- KOLOM AKSI --}}
                                <td>

                                    {{-- TOMBOL UBAH --}}
                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="{{ route('master.'.$resource.'.edit', $row->{$config['key']}) }}"
                                    >
                                        Ubah
                                    </a>


                                    {{-- STATUS SATUAN, VENDOR, BARANG --}}
                                    @if(in_array($resource, ['satuan', 'vendor', 'barang'], true))

                                        @php
                                            $isActive = $resource === 'vendor'
                                                ? in_array((string) $row->status, ['A', '1'], true)
                                                : (int) $row->status === 1;
                                        @endphp

                                        <form
                                            class="d-inline"
                                            method="POST"
                                            action="{{ route('master.'.$resource.'.status', $row->{$config['key']}) }}"
                                        >

                                            @csrf
                                            @method('PATCH')

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="{{ $resource === 'vendor' ? ($isActive ? 'N' : 'A') : ($isActive ? '0' : '1') }}"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-secondary"
                                            >

                                                {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}

                                            </button>

                                        </form>

                                    @endif


                                    {{-- STATUS KHUSUS MARGIN --}}
                                    @if($resource === 'margin')

                                        <form
                                            method="POST"
                                            class="d-inline"
                                            action="{{ route('master.margin.status', [
                                                'id' => $row->idmargin_penjualan,
                                                'status' => (int) $row->status === 1 ? 0 : 1,
                                            ]) }}"
                                        >

                                            @csrf
                                            @method('PATCH')

                                            @if((int) $row->status === 1)

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                >
                                                    Nonaktifkan
                                                </button>

                                            @else

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-success"
                                                >
                                                    Aktifkan
                                                </button>

                                            @endif

                                        </form>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="10">
                                    Belum ada data.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </x-card>

    </div>

</div>

@endsection
