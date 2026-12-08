@extends('layouts.app')

@section('baslik', 'PDF Yükle — Fatura Takip')

@section('icerik')
    <section class="bolum dar">
        <h2>Fatura / Pusula Yükle</h2>
        <p class="aciklama">e-Arşiv / e-Fatura PDF'lerini seçin; veriler otomatik okunur, kaydetmeden önce kontrol edip düzeltebilirsiniz. Aynı anda birden fazla dosya yükleyebilirsiniz. Belge türü <strong>gider pusulası</strong> iken Excel listesi (.xlsx) de yükleyebilirsiniz — her satır ayrı pusula olarak içe aktarılır.</p>

        <form method="post" action="{{ route('fatura.yukle.post') }}" enctype="multipart/form-data" class="form"
              id="yukle-form"
              data-parca-url="{{ route('fatura.yukle.parca') }}"
              data-onizleme-url="{{ route('fatura.yukle.onizleme', ['id' => '__ID__']) }}">
            @csrf

            <div class="form-izgara">
                <label>Belge Türü
                    <select name="yon">
                        <option value="satis">Satış (kesilen fatura)</option>
                        <option value="gelen">Gelen fatura (tedarikçi alışı)</option>
                        <option value="pusula">Gider pusulası (iade)</option>
                    </select>
                </label>
            </div>

            <div id="birakma-alani" class="birakma-alani">
                <input type="file" name="pdfler[]" id="pdf-girdi" accept="application/pdf,.pdf,.xlsx" multiple hidden>
                <div class="birakma-icerik">
                    <div class="birakma-ikon">📄</div>
                    <p><strong>Dosyaları buraya sürükleyip bırakın</strong> (PDF; pusulada Excel de olur)</p>
                    <p class="aciklama">veya tıklayıp dosya seçin — tek tek ya da toplu, istediğiniz kadar ekleyebilirsiniz</p>
                </div>
            </div>

            <ul id="dosya-listesi" class="dosya-listesi"></ul>

            <div class="form-alt">
                <button type="submit" class="btn btn-birincil" id="yukle-gonder" disabled>Yükle ve Oku</button>
                <span id="dosya-sayac" class="aciklama"></span>
            </div>
        </form>
    </section>
@endsection
