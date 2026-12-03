/**
 * Workspace formulasi ransum — Linear Programming & Advanced Trial and Error.
 * Kalkulator di sini adalah cerminan NutritionCalculator (PHP) untuk umpan balik real-time;
 * saat disimpan, server menghitung ulang seluruh hasil dari snapshot (otoritatif).
 */
const TOL = 1e-6;
const tol = (b) => TOL * Math.max(1, Math.abs(b));
const num = (v) => (v === '' || v === null || v === undefined || Number.isNaN(Number(v))) ? null : Number(v);

export default (cfg) => {
    // instance Chart.js disimpan di luar state reaktif Alpine
    const charts = {};
    return {
    ternakList: cfg.ternak,
    template: cfg.template,
    bolehSimpan: cfg.bolehSimpan,
    urls: cfg.urls,
    ternakId: '',
    faseId: '',
    data: null,
    loading: false,
    tab: 'bahan',
    pilih: {},
    kebutuhan: {},
    totalBerat: 100,
    filterKategori: '',
    cari: '',
    lp: { running: false, res: null, error: null, tampilModel: false },
    simpan: { buka: false, metode: 'TRIAL', nama: '', catatan: '', proses: false, error: null },
    penyeimbang: '',
    autoSeimbang: false,

    init() {
        if (this.template) {
            const t = this.ternakList.find((x) => x.fase.some((f) => f.id === this.template.fase_id));
            if (t) { this.ternakId = t.id; this.faseId = this.template.fase_id; this.totalBerat = this.template.total_berat; this.muat(true); }
        } else if (cfg.faseAwal) {
            const t = this.ternakList.find((x) => x.fase.some((f) => f.id === cfg.faseAwal));
            if (t) { this.ternakId = t.id; this.faseId = cfg.faseAwal; this.muat(false); }
        }
        this.$watch('tab', () => this.$nextTick(() => this.gambar()));
        this.$watch('pilih', () => { if (this.tab === 'trial') this.$nextTick(() => this.gambar()); }, { deep: true });
        this.$watch('kebutuhan', () => this.$nextTick(() => this.gambar()), { deep: true });
    },

    get ternak() { return this.ternakList.find((t) => t.id == this.ternakId) || null; },
    get faseList() { return this.ternak ? this.ternak.fase : []; },
    get basis() { return this.data ? this.data.fase.basis : 'DM'; },
    get kategoriList() { return this.data ? [...new Set(this.data.bahan.map((b) => b.kategori))] : []; },
    get bahanTersaring() {
        if (!this.data) return [];
        const q = this.cari.toLowerCase();
        return this.data.bahan.filter((b) => (!this.filterKategori || b.kategori === this.filterKategori)
            && (!q || b.nama.toLowerCase().includes(q) || b.kode.toLowerCase().includes(q)));
    },
    get terpilih() { return this.data ? this.data.bahan.filter((b) => this.pilih[b.id]) : []; },
    get jumlahTerpilih() { return Object.keys(this.pilih).length; },
    get nutrisiDipakai() { return this.data ? this.data.nutrisi : []; },

    gantiTernak() { this.faseId = ''; this.data = null; this.pilih = {}; this.lp.res = null; },

    async muat(dariTemplate = false) {
        if (!this.faseId) return;
        this.loading = true; this.lp.res = null;
        try {
            const r = await fetch(this.urls.data.replace('__ID__', this.faseId), { headers: { Accept: 'application/json' } });
            this.data = await r.json();
            const keb = {};
            this.data.nutrisi.forEach((n) => {
                const k = this.data.kebutuhan[n.kode];
                keb[n.kode] = { min: k ? num(k.min) : null, max: k ? num(k.max) : null };
            });
            this.pilih = {};
            if (dariTemplate && this.template) {
                Object.entries(this.template.kebutuhan || {}).forEach(([k, v]) => { if (keb[k]) keb[k] = { min: num(v.min), max: num(v.max) }; });
                this.template.bahan.forEach((b) => {
                    if (this.data.bahan.find((x) => x.id === b.id)) {
                        this.pilih[b.id] = { harga: b.harga, min: b.min, max: b.max, persen: Number(this.template.komposisi[b.id] || 0), kunci: false };
                    }
                });
                this.tab = this.template.tab;
                if (this.tab === 'lp') this.$nextTick(() => this.optimasi());
            }
            this.kebutuhan = keb;
        } catch (e) {
            alert('Gagal memuat data fase: ' + e.message);
        } finally {
            this.loading = false;
        }
    },

    toggle(b) {
        if (this.pilih[b.id]) { delete this.pilih[b.id]; this.pilih = { ...this.pilih }; return; }
        this.pilih = { ...this.pilih, [b.id]: { harga: b.harga, min: null, max: b.maks_saran, persen: 0, kunci: false } };
    },
    pilihKategori(kat) {
        this.data.bahan.filter((b) => b.kategori === kat && !this.pilih[b.id]).forEach((b) => this.toggle(b));
    },
    kosongkan() { this.pilih = {}; this.lp.res = null; },
    resetKebutuhan(kode) {
        const k = this.data.kebutuhan[kode];
        this.kebutuhan[kode] = { min: k ? num(k.min) : null, max: k ? num(k.max) : null };
    },
    kebutuhanDiubah(kode) {
        const k = this.data?.kebutuhan[kode];
        const c = this.kebutuhan[kode];
        if (!c) return false;
        return num(c.min) !== (k ? num(k.min) : null) || num(c.max) !== (k ? num(k.max) : null);
    },

    // ================= KALKULATOR (cermin PHP) =================
    hitung(komp) {
        const basis = this.basis;
        const list = this.terpilih;
        let total = 0, sAf = 0, sDm = 0, biayaBasis = 0;
        list.forEach((b) => { const p = Number(komp[b.id] || 0); total += p; sAf += p / b.bk; sDm += p * b.bk; });
        const baris = list.map((b) => {
            const p = Number(komp[b.id] || 0);
            const pDm = basis === 'DM' ? p : (sDm > 0 ? (p * b.bk) / sDm * 100 : 0);
            const pAf = basis === 'DM' ? (sAf > 0 ? (p / b.bk) / sAf * 100 : 0) : p;
            const harga = Number(this.pilih[b.id]?.harga ?? b.harga);
            const hb = basis === 'DM' ? harga * 100 / b.bk : harga;
            biayaBasis += p / 100 * hb;
            const berat = pAf / 100 * Number(this.totalBerat || 0);
            return { id: b.id, nama: b.nama, persen: p, persen_bk: pDm, persen_af: pAf, harga, harga_basis: hb, berat, biaya: berat * harga };
        });
        const bkR = total > 0 ? (basis === 'DM' ? (sAf > 0 ? total / sAf : 0) : sDm / total) : 0;
        const nutrisi = {};
        let memenuhi = Math.abs(total - 100) <= 1e-4;
        const kurangData = {};
        this.data.nutrisi.forEach((n) => {
            let v = 0; const tanpa = [];
            if (n.kode === 'BK') v = bkR;
            else list.forEach((b) => {
                const p = Number(komp[b.id] || 0);
                if (b.nilai[n.kode] === undefined) { if (p > TOL) tanpa.push(b.nama); return; }
                v += p / 100 * b.nilai[n.kode];
            });
            const k = this.kebutuhan[n.kode] || {};
            const min = num(k.min), max = num(k.max);
            let status = null;
            if (min !== null || max !== null) {
                status = 'ok';
                if (min !== null && v < min - tol(min)) status = 'kurang';
                else if (max !== null && v > max + tol(max)) status = 'lebih';
                if (status !== 'ok') memenuhi = false;
                if (tanpa.length) kurangData[n.kode] = tanpa;
            }
            const pem = min ? v / min * 100 : (max ? v / max * 100 : null);
            nutrisi[n.kode] = { ...n, nilai: v, min, max, status, pemenuhan: pem, tanpa,
                nilai_bk: n.kode === 'BK' ? 100 : (basis === 'DM' ? v : (bkR > 0 ? v * 100 / bkR : 0)),
                nilai_af: n.kode === 'BK' ? bkR : (basis === 'AF' ? v : v * bkR / 100) };
        });
        const biayaBk = basis === 'DM' ? (total > 0 ? biayaBasis / (total / 100) : 0) : 0;
        const biayaAf = basis === 'DM' ? biayaBk * bkR / 100 : (total > 0 ? biayaBasis / (total / 100) : 0);
        return {
            total, bkR, baris, nutrisi, memenuhi, kurangData,
            biayaAf, biayaBk: basis === 'DM' ? biayaBk : (bkR > 0 ? biayaAf * 100 / bkR : 0),
            totalBiaya: baris.reduce((s, r) => s + r.biaya, 0),
        };
    },

    get komposisiTrial() { const o = {}; Object.entries(this.pilih).forEach(([id, p]) => { o[id] = Number(p.persen || 0); }); return o; },
    get hasil() { return this.data ? this.hitung(this.komposisiTrial) : null; },
    get jumlahMasalah() { return this.hasil ? Object.values(this.hasil.nutrisi).filter((n) => n.status && n.status !== 'ok').length : 0; },

    // ================= TRIAL & ERROR =================
    ubahPersen(id) {
        const p = this.pilih[id];
        p.persen = Math.max(0, Math.min(100, Number(p.persen) || 0));
        if (this.autoSeimbang && this.penyeimbang && Number(this.penyeimbang) !== Number(id)) this.isiSisa();
    },
    isiSisa() {
        const id = this.penyeimbang;
        if (!id || !this.pilih[id]) return;
        const lain = Object.entries(this.pilih).filter(([k]) => k != id).reduce((s, [, p]) => s + Number(p.persen || 0), 0);
        this.pilih[id].persen = Math.max(0, +(100 - lain).toFixed(4));
    },
    seimbangkan() {
        const ent = Object.values(this.pilih);
        const kunci = ent.filter((p) => p.kunci).reduce((s, p) => s + Number(p.persen || 0), 0);
        const bebas = ent.filter((p) => !p.kunci);
        const sisa = 100 - kunci;
        if (!bebas.length || sisa < 0) return alert('Tidak dapat menyeimbangkan: bahan terkunci sudah melebihi 100%.');
        const s = bebas.reduce((a, p) => a + Number(p.persen || 0), 0);
        bebas.forEach((p) => { p.persen = s > 0 ? +(Number(p.persen || 0) / s * sisa).toFixed(4) : +(sisa / bebas.length).toFixed(4); });
        const selisih = +(100 - Object.values(this.pilih).reduce((a, p) => a + Number(p.persen), 0)).toFixed(4);
        if (selisih !== 0) { const m = bebas.reduce((a, b) => (Number(b.persen) > Number(a.persen) ? b : a)); m.persen = +(Number(m.persen) + selisih).toFixed(4); }
    },
    rataKan() {
        const ids = Object.keys(this.pilih);
        ids.forEach((id) => { this.pilih[id].persen = +(100 / ids.length).toFixed(4); this.pilih[id].kunci = false; });
        this.seimbangkan();
    },
    nolkan() { Object.values(this.pilih).forEach((p) => { if (!p.kunci) p.persen = 0; }); },

    /** Saran cerdas: bahan termurah per unit nutrisi yang kurang, dan kontributor terbesar untuk nutrisi berlebih. */
    get saran() {
        const h = this.hasil;
        if (!h || h.total <= 0) return [];
        const out = [];
        Object.values(h.nutrisi).forEach((n) => {
            if (!n.status || n.status === 'ok' || n.kode === 'BK') return;
            const kandidat = this.terpilih.filter((b) => !this.pilih[b.id].kunci && b.nilai[n.kode] !== undefined);
            if (n.status === 'kurang') {
                const c = kandidat.filter((b) => b.nilai[n.kode] > n.nilai)
                    .map((b) => ({ b, unit: (this.basis === 'DM' ? this.pilih[b.id].harga * 100 / b.bk : this.pilih[b.id].harga) / b.nilai[n.kode] }))
                    .sort((a, c2) => a.unit - c2.unit)[0];
                out.push({ tipe: 'kurang', n, teks: c ? `Naikkan ${c.b.nama} (kandungan ${fmt(c.b.nilai[n.kode], 2)} ${n.satuan}, sumber ${n.nama} termurah di antara bahan terpilih).`
                    : `Tidak ada bahan terpilih yang kandungan ${n.nama}-nya lebih tinggi dari ransum saat ini — tambahkan bahan sumber ${n.nama}.`, id: c?.b.id });
            } else {
                const c = kandidat.map((b) => ({ b, kontribusi: this.pilih[b.id].persen / 100 * b.nilai[n.kode] })).sort((a, c2) => c2.kontribusi - a.kontribusi)[0];
                out.push({ tipe: 'lebih', n, teks: c ? `Kurangi ${c.b.nama} (penyumbang ${n.nama} terbesar: ${fmt(c.kontribusi, 3)} ${n.satuan}).` : `Kurangi bahan dengan ${n.nama} tinggi.`, id: c?.b.id });
            }
        });
        return out;
    },

    salinDariLp() {
        if (!this.lp.res?.komposisi) return;
        Object.keys(this.pilih).forEach((id) => { this.pilih[id].persen = +Number(this.lp.res.komposisi[id] || 0).toFixed(4); this.pilih[id].kunci = false; });
        const ids = Object.keys(this.pilih);
        const sisa = +(100 - ids.reduce((s, id) => s + this.pilih[id].persen, 0)).toFixed(4);
        if (sisa !== 0 && ids.length) { const m = ids.reduce((a, b) => (this.pilih[b].persen > this.pilih[a].persen ? b : a)); this.pilih[m].persen = +(this.pilih[m].persen + sisa).toFixed(4); }
        this.tab = 'trial';
    },

    // ================= LP =================
    payload(extra = {}) {
        return {
            fase_id: this.faseId,
            total_berat: Number(this.totalBerat) || 100,
            bahan: this.terpilih.map((b) => ({ id: b.id, harga: Number(this.pilih[b.id].harga ?? b.harga), min: num(this.pilih[b.id].min), max: num(this.pilih[b.id].max) })),
            kebutuhan: Object.fromEntries(Object.entries(this.kebutuhan).map(([k, v]) => [k, { min: num(v.min), max: num(v.max) }])),
            ...extra,
        };
    },
    async kirim(url, body) {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(body),
        });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) {
            const msg = j.errors ? Object.values(j.errors).flat().join('\n') : (j.message || 'Terjadi kesalahan (' + r.status + ')');
            const err = new Error(msg); err.data = j; throw err;
        }
        return j;
    },
    async optimasi() {
        if (!this.jumlahTerpilih) return alert('Pilih bahan pakan terlebih dahulu.');
        this.lp.running = true; this.lp.error = null;
        try {
            this.lp.res = await this.kirim(this.urls.optimasi, this.payload());
            this.$nextTick(() => this.gambar());
        } catch (e) { this.lp.error = e.message; this.lp.res = null; } finally { this.lp.running = false; }
    },
    lpBaris() {
        const r = this.lp.res; if (!r) return [];
        const h = r.hasil || r.hasil_terdekat; if (!h) return [];
        return h.komposisi.filter((x) => x.persen > 0).sort((a, b) => b.persen - a.persen);
    },
    get lpHasil() { return this.lp.res ? (this.lp.res.hasil || this.lp.res.hasil_terdekat) : null; },

    // ================= SIMPAN =================
    bukaSimpan(metode) {
        this.simpan.metode = metode; this.simpan.error = null;
        const f = this.data.fase.nama, t = this.data.ternak.nama;
        this.simpan.nama = `${t} ${f} – ${metode === 'LP' ? 'LP biaya minimum' : 'Trial'}`;
        this.simpan.buka = true;
    },
    async kirimSimpan() {
        this.simpan.proses = true; this.simpan.error = null;
        try {
            const body = this.payload({ metode: this.simpan.metode, nama: this.simpan.nama, catatan: this.simpan.catatan, sumber_formulasi_id: this.template?.id || null });
            if (this.simpan.metode === 'TRIAL') body.komposisi = this.komposisiTrial;
            const j = await this.kirim(this.urls.simpan, body);
            window.location = j.redirect;
        } catch (e) { this.simpan.error = e.message; } finally { this.simpan.proses = false; }
    },

    // ================= GRAFIK =================
    gambar() {
        if (!this.data || !window.Chart) return;
        const h = this.tab === 'lp' ? this.lpHasilJs() : this.hasil;
        const el = this.tab === 'lp' ? this.$refs.chartLp : this.$refs.chartTrial;
        const pie = this.tab === 'lp' ? this.$refs.pieLp : this.$refs.pieTrial;
        if (!h || !el) return;
        const rows = Object.values(h.nutrisi).filter((n) => n.status && n.pemenuhan !== null);
        const key = this.tab;
        const warna = rows.map((n) => (n.status === 'ok' ? '#059669' : n.status === 'kurang' ? '#dc2626' : '#d97706'));
        const ds = { labels: rows.map((n) => n.nama), datasets: [{ label: '% pemenuhan kebutuhan', data: rows.map((n) => +Number(n.pemenuhan).toFixed(2)), backgroundColor: warna, borderRadius: 6 }] };
        if (charts[key] && charts[key].canvas === el) { charts[key].data = ds; charts[key].update('none'); }
        else {
            charts[key]?.destroy(); Chart.getChart(el)?.destroy();
            charts[key] = new Chart(el, { type: 'bar', data: ds, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => `${fmt(c.raw, 2)}% dari ${rows[c.dataIndex].min !== null ? 'minimum' : 'maksimum'}` } } },
                scales: { x: { suggestedMin: 0, suggestedMax: 150, ticks: { callback: (v) => v + '%' } } } } });
        }
        if (pie) {
            const items = h.baris.filter((r) => r.persen > 0);
            const pal = ['#047857', '#f59e0b', '#2563eb', '#db2777', '#7c3aed', '#0891b2', '#65a30d', '#ea580c', '#475569', '#be123c', '#0d9488', '#a16207'];
            const pd = { labels: items.map((r) => r.nama), datasets: [{ data: items.map((r) => +r.persen.toFixed(4)), backgroundColor: items.map((_, i) => pal[i % pal.length]), borderWidth: 1 }] };
            const pk = key + 'Pie';
            if (charts[pk] && charts[pk].canvas === pie) { charts[pk].data = pd; charts[pk].update('none'); }
            else { charts[pk]?.destroy(); Chart.getChart(pie)?.destroy(); charts[pk] = new Chart(pie, { type: 'doughnut', data: pd, options: { animation: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } }, cutout: '60%' } }); }
        }
    },
    lpHasilJs() {
        const h = this.lpHasil; if (!h) return null;
        return { nutrisi: h.nutrisi, baris: h.komposisi };
    },
    statusKelas(s) { return s === 'ok' ? 'text-emerald-700 bg-emerald-50' : s === 'kurang' ? 'text-red-700 bg-red-50' : s === 'lebih' ? 'text-amber-800 bg-amber-50' : 'text-slate-400'; },
    statusTeks(s) { return s === 'ok' ? '✓ Memenuhi' : s === 'kurang' ? '▼ Kurang' : s === 'lebih' ? '▲ Berlebih' : '–'; },
};
};
