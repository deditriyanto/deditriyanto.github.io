// Tampilan halaman Penilaian OBE.
(() => {
  const $ = (s) => document.querySelector(s);
  const aman = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
  const desimal = (v, d = 1) => (v === null || v === undefined ? '' : v.toLocaleString('id-ID', { maximumFractionDigits: d }));
  const salinan = (o) => JSON.parse(JSON.stringify(o));
  const KUNCI = 'penilaian-obe';
  const TAB = { ringkasan: 'Ringkasan', nilai: 'Isi nilai', mahasiswa: 'Capaian mahasiswa', borang: 'Borang dan tindak lanjut', asisten: 'Asisten AI', pengaturan: 'Pengaturan' };

  // Di server kampus, nilai berasal dari LMS dan susunan OBE disimpan di database.
  const server = typeof OBE_SERVER === 'undefined' ? null : OBE_SERVER;
  const aturPisah = (m, pisah) => { if (server) m.pisah = pisah; else OBE.aturPisah(m, pisah); };

  let data = { aktif: OBE_CONTOH.id, mk: [salinan(OBE_CONTOH)] };
  if (!server) try { const s = JSON.parse(localStorage.getItem(KUNCI)); if (s?.mk?.length) data = s; } catch { /* mulai dari contoh */ }
  if (server) TAB.nilai = 'Nilai';
  let sebelum = null;
  let sample = null;
  let batal = null;
  const minta = { tugas: 'tindak', kode: '', komponen: '', catatan: '', hasil: '' };

  const mk = () => data.mk.find((m) => m.id === data.aktif) || data.mk[0];
  const tab = () => (TAB[location.hash.slice(1)] ? location.hash.slice(1) : 'ringkasan');
  let gagalSimpan = false;
  const simpan = () => {
    if (server) { server.simpan(mk(), () => kabar('Perubahan belum tersimpan. Periksa koneksi, lalu ubah sekali lagi.', { galat: true })); return; }
    try { localStorage.setItem(KUNCI, JSON.stringify(data)); gagalSimpan = false; } catch {
      if (!gagalSimpan) kabar('Browser ini tidak bisa menyimpan data. Nilai akan hilang saat halaman ditutup.', { galat: true });
      gagalSimpan = true;
    }
  };
  const kabar = (teks, { galat = false, urung = false } = {}) => {
    $('[data-kabar]').innerHTML = teks ? `<p class="${galat ? 'galat' : ''}"><span>${aman(teks)}</span>${urung ? '<button class="teks" style="padding:0" data-aksi="urung">Urungkan</button>' : ''}</p>` : '';
  };
  const ubah = (teks, kerja) => { sebelum = JSON.stringify(data); kerja(); simpan(); gambar(); kabar(teks, { urung: true }); };

  const judul = () => {
    const m = mk();
    const r = OBE.rekap(m);
    const capai = r.cpmk.filter((x) => x.capai).length;
    $('[data-judul]').innerHTML = `<div><h1>${aman(m.nama)}</h1><p>${m.contoh ? 'Contoh penilaian OBE dengan nilai mahasiswa fiktif.' : `${aman(m.prodi)}.`} ${m.tahun ? `Tahun akademik ${aman(m.tahun)}.` : ''}</p>
${data.mk.length > 1 ? `<select id="pilih-mk" aria-label="Pilih mata kuliah">${data.mk.map((x) => `<option value="${aman(x.id)}"${x === m ? ' selected' : ''}>${aman(x.nama)}</option>`).join('')}</select>` : ''}</div>
<dl><div><dt>CPMK mencapai target</dt><dd>${r.hasil.length ? `${capai} <small>dari ${m.cpmk.length}</small>` : 'Belum ada'}</dd></div><div><dt>Nilai lengkap</dt><dd>${r.hasil.length} <small>dari ${m.nilai.length} mahasiswa</small></dd></div></dl>`;
  };

  const batang = (m, x) => `<div class="batang"><div><b>${aman(x.kode)}</b><small>${aman(x.aspek || x.isi)}</small></div>
<div class="jalur" role="img" aria-label="${aman(x.kode)}: ${x.persen === null ? 'belum ada data' : `${desimal(x.persen)} persen lulus, target ${m.target} persen`}"><i class="${x.capai ? '' : 'kurang'}" style="width:${x.persen || 0}%"></i><b style="left:${m.target}%"></b></div>
<div class="capai">${x.persen === null ? 'Belum ada data' : `<b>${desimal(x.persen)}%</b> (${x.lulus} dari ${x.total})<br><span class="${x.capai ? '' : 'rendah'}">${x.capai ? 'Mencapai target' : 'Di bawah target'}</span>`}</div></div>`;

  const panel = {
    ringkasan(m) {
      const r = OBE.rekap(m);
      if (!r.hasil.length) return `<section><h2>Belum ada nilai yang lengkap</h2><p class="redup">${server ? 'Capaian CPMK dan CPL muncul setelah semua komponen seorang mahasiswa selesai dinilai di LMS.' : 'Isi nilai per komponen, atau unggah dari Excel. Capaian CPMK dan CPL akan terhitung sendiri.'}</p>${server ? '' : '<a class="tombol" href="#nilai">Isi nilai</a>'}${daftarTemuan()}</section>`;
      const kurang = r.cpmk.filter((x) => !x.capai);
      const orang = r.hasil.map((h) => ({ no: h.no, k: m.cpmk.filter((c) => h.nilai[c.kode] !== null && !OBE.lulus(m, h.nilai[c.kode])) })).filter((h) => h.k.length);
      const sumbu = `<div class="batang kaki2"><span></span><div class="sumbu"><span style="left:${m.target}%">Target ${m.target}%</span></div><span></span></div>`;
      const tersamar = r.cpl.filter((l) => l.capai && m.cpmk.some((c) => c.cpl.includes(l.kode) && kurang.some((k) => k.kode === c.kode)));
      return `<section><h2>${kurang.length ? `${aman(kurang.map((x) => x.kode).join(', '))} belum mencapai target` : 'Semua CPMK mencapai target'}</h2>
<p class="redup">Persen mahasiswa dengan nilai CPMK minimal ${m.ambang}. Targetnya ${m.target}% mahasiswa.</p><div class="grafik">${sumbu}${r.cpmk.map((x) => batang(m, x)).join('')}</div>
${kurang.length ? '<div class="aksi"><a class="tombol" href="#borang">Isi tindak lanjut</a></div>' : ''}</section>
<section><h2>Capaian CPL dari mata kuliah ini</h2><p class="redup">${tersamar.length ? `${aman(tersamar.map((x) => x.kode).join(', '))} mencapai target walaupun ada CPMK di dalamnya yang belum, karena nilai CPL adalah rerata CPMK.` : 'Nilai CPL adalah rerata berbobot dari CPMK yang mendukungnya.'}</p>
<div class="grafik">${sumbu}${r.cpl.map((x) => batang(m, x)).join('')}</div></section>
<section><h2>Mahasiswa yang perlu dibantu</h2>${orang.length ? `<p class="redup">${orang.length} dari ${r.hasil.length} mahasiswa memiliki CPMK di bawah ${m.ambang}.</p><ul class="orang">${orang.map((o) => `<li><b>${aman(o.no)}</b> ${aman(o.k.map((c) => c.kode).join(', '))}</li>`).join('')}</ul>` : `<p class="redup">Tidak ada mahasiswa dengan CPMK di bawah ${m.ambang}.</p>`}</section>`;
    },

    nilai(m) {
      const kol = OBE.kolom(m);
      if (server) return `<section><h2>Nilai per komponen</h2><p class="redup">Terisi otomatis dari kegiatan LMS yang nilainya sudah disahkan. Nilai komponen adalah rerata berbobot kegiatannya, dan baru muncul setelah semua kegiatannya dinilai. Untuk mengubahnya, buka <a href="lms.php?mk=${server.nomor}&bagian=nilai">Nilai per kegiatan</a>.</p>
${m.nilai.length ? `<div class="gulir"><table><thead><tr><th>No Mhs</th>${kol.map((k) => `<th class="a">${aman(k.nama)}</th>`).join('')}<th>Status</th></tr></thead><tbody>${m.nilai.map((x) => `<tr><th>${aman(x.no)}</th>${kol.map((k) => `<td class="a">${x.n[k.id] === undefined ? '-' : desimal(x.n[k.id], 2)}</td>`).join('')}<td>${statusTeks(m, x, kol) || 'Belum ada nilai'}</td></tr>`).join('')}</tbody></table></div>` : `<a class="tombol" href="lms.php?mk=${server.nomor}&bagian=peserta">Tambah peserta</a>`}${daftarTemuan()}</section>`;
      return `<section><h2>Isi nilai per komponen</h2><p class="redup">Cukup ${kol.length} nilai per mahasiswa, dari 0 sampai 100. Anda bisa menempel blok sel dari Excel langsung ke tabel. Pakai nomor samaran, bukan nama.</p>
<div class="aksi"><button class="tombol" data-aksi="unggah">Unggah Excel atau CSV</button><button class="teks" data-aksi="tambah">Tambah mahasiswa</button><button class="teks" data-aksi="kosong">Kosongkan nilai</button>${m.id === OBE_CONTOH.id ? '<button class="teks" data-aksi="contoh">Pakai nilai contoh</button>' : ''}</div>
<div class="gulir"><table class="isian"><thead><tr><th>No Mhs</th>${kol.map((k) => `<th>${aman(k.nama)}<br><small class="redup">${k.cpmk.reduce((a, c) => a + OBE.bobot(m, c, k.komponen), 0)}%</small></th>`).join('')}<th>Status</th><th></th></tr></thead>
<tbody>${m.nilai.map((x, i) => `<tr data-b="${i}"><td><input class="no" data-k="-1" value="${aman(x.no)}" aria-label="Nomor mahasiswa baris ${i + 1}"></td>${kol.map((k, j) => { const v = x.n[k.id]; const n = OBE.angka(v); return `<td><input inputmode="decimal" data-k="${j}" value="${aman(typeof v === 'number' ? String(v).replace('.', ',') : v)}"${v !== undefined && v !== '' && !OBE.sah(n) ? ' aria-invalid="true"' : ''} aria-label="${aman(`${k.nama} ${x.no}`)}"></td>`; }).join('')}<td data-status>${statusTeks(m, x, kol)}</td><td><button class="teks" data-aksi="hapus" data-i="${i}" aria-label="Hapus ${aman(x.no)}">Hapus</button></td></tr>`).join('')}</tbody></table></div>
<p class="redup" style="margin-top:20px">Berkas dibaca di browser Anda dan tidak dikirim ke mana pun. File dari template Rekap Capaian CPL-CPMK mata kuliah lain juga bisa diunggah; CPL, CPMK, dan bobotnya ikut terbaca.</p></section>`;
    },

    mahasiswa(m) {
      const r = OBE.rekap(m);
      const semua = [...m.cpmk, ...m.cpl];
      const sel = (v) => (v === null ? '<td class="a">-</td>' : `<td class="a${OBE.lulus(m, v) ? '' : ' rendah'}">${desimal(v)}</td>`);
      return `<section><h2>Capaian setiap mahasiswa</h2><p class="redup">Dihitung otomatis dari nilai komponen. Angka tebal oranye berarti di bawah ${m.ambang}. Mahasiswa dengan nilai belum lengkap tidak dihitung.</p>
<div class="aksi"><button class="tombol" data-aksi="salin-mhs">Salin tabel untuk Excel</button><button class="teks" data-aksi="salin-inti">Salin kolom CPMK untuk file 00-INTI</button></div>
<div class="gulir"><table><thead><tr><th>No Mhs</th>${semua.map((x) => `<th class="a">${aman(x.kode)}</th>`).join('')}<th class="a">Nilai akhir</th></tr></thead>
<tbody>${r.hasil.map((h) => `<tr><th>${aman(h.no)}</th>${semua.map((x) => sel(h.nilai[x.kode])).join('')}<td class="a">${desimal(h.akhir)}</td></tr>`).join('')}</tbody>
<tfoot><tr><th>Persen lulus</th>${[...r.cpmk, ...r.cpl].map((x) => `<td class="a">${x.persen === null ? '-' : `${desimal(x.persen)}%`}</td>`).join('')}<td></td></tr></tfoot></table></div></section>`;
    },

    borang(m) {
      const r = OBE.rekap(m);
      const semua = [...r.cpmk, ...r.cpl];
      const kurang = semua.filter((x) => x.capai === false);
      const STATUS = ['Belum dimulai', 'Berjalan', 'Selesai'];
      return `<section><h2>Tabel borang</h2><p class="redup">Terisi otomatis. Cek ulang dengan instrumen akreditasi yang berlaku.</p><div class="aksi"><button class="tombol" data-aksi="salin-borang">Salin tabel untuk Excel atau Word</button></div>
<div class="gulir"><table><thead><tr><th>Capaian</th><th>Rumusan</th><th class="a">Lulus</th><th class="a">Persen</th><th>Status</th></tr></thead><tbody>${semua.map((x) => `<tr><th>${aman(x.kode)}</th><td style="min-width:240px">${aman(x.isi)}</td><td class="a" style="white-space:nowrap">${x.lulus} dari ${x.total}</td><td class="a">${x.persen === null ? '-' : `${desimal(x.persen)}%`}</td><td class="${x.capai === false ? 'rendah' : ''}" style="white-space:nowrap">${statusCapai(x)}</td></tr>`).join('')}</tbody></table></div></section>
<section><h2>Tindak lanjut</h2><p class="redup">${kurang.length ? 'Hanya diisi untuk capaian yang di bawah target.' : r.hasil.length ? 'Tidak ada capaian di bawah target, jadi tidak ada yang perlu diisi.' : 'Muncul setelah ada nilai yang lengkap.'}</p>
${kurang.map((x) => { const t = m.tindak[x.kode] || {}; const id = aman(x.kode); return `<div class="tl tumpuk"><h3 style="margin:0">${id}, ${desimal(x.persen)}% lulus</h3><div class="kisi2"><label>Penyebab<textarea id="sebab-${id}" rows="5" data-tl="${id}" data-f="sebab">${aman(t.sebab)}</textarea></label><label>Rencana perbaikan<textarea id="rencana-${id}" rows="5" data-tl="${id}" data-f="rencana">${aman(t.rencana)}</textarea></label><label>Penanggung jawab<input id="pj-${id}" style="width:100%" data-tl="${id}" data-f="pj" value="${aman(t.pj)}"></label><label>Status<select id="status-${id}" data-tl="${id}" data-f="status">${STATUS.map((s) => `<option${t.status === s ? ' selected' : ''}>${s}</option>`).join('')}</select></label></div><div><button class="tombol" data-aksi="draf" data-kode="${id}">Buat draf dengan AI</button></div></div>`; }).join('')}</section>`;
    },

    asisten(m) {
      const p = minta;
      const semua = [...m.cpmk, ...m.cpl];
      const target = p.tugas === 'soal' ? m.cpmk : semua;
      if (!target.some((x) => x.kode === p.kode)) p.kode = (OBE.rekap(m).cpmk.find((x) => x.capai === false) || m.cpmk[0]).kode;
      const komp = m.komponen.filter((k) => OBE.bobot(m, p.kode, k.id) > 0).map((k) => k.nama);
      if (!komp.includes(p.komponen)) p.komponen = komp[0] || '';
      const opsi = (a, v) => a.map(([k, t]) => `<option value="${aman(k)}"${k === v ? ' selected' : ''}>${aman(t)}</option>`).join('');
      return `<section><h2>Asisten AI</h2><p class="redup">Asisten menyusun draf, dosen yang memutuskan. Perhitungan nilai tetap memakai rumus, bukan AI.</p>
<div class="dua2"><div class="tumpuk"><label>Yang dibuat<select id="ai-tugas" data-m="tugas">${opsi(Object.entries(ASISTEN.tugas).map(([k, t]) => [k, t.nama]), p.tugas)}</select></label>
${/tindak|soal/.test(p.tugas) ? `<label>${p.tugas === 'soal' ? 'CPMK' : 'Capaian'}<select id="ai-kode" data-m="kode">${opsi(target.map((x) => [x.kode, x.kode]), p.kode)}</select></label>` : ''}
${p.tugas === 'soal' ? `<label>Komponen<select id="ai-komponen" data-m="komponen">${opsi(komp.map((k) => [k, k]), p.komponen)}</select></label>` : ''}
<label>Catatan Anda (boleh kosong)<textarea id="ai-catatan" rows="5" data-m="catatan" placeholder="${aman(ASISTEN.tugas[p.tugas].catatan)}">${aman(p.catatan)}</textarea></label>
<div class="aksi" style="margin:0">${sample ? `<button class="tombol" data-aksi="jalankan">${batal ? 'Hentikan' : 'Buat draf'}</button><button class="teks" data-aksi="salin-perintah">Salin perintah</button>` : '<button class="tombol" data-aksi="salin-perintah">Salin perintah</button><a href="https://claude.ai/new" target="_blank" rel="noopener">Buka Claude</a>'}</div>
${sample ? '' : `<p class="redup">${server ? 'Asisten belum tersambung langsung karena kunci AI belum diisi di server.' : 'Di website publik, asisten belum tersambung langsung karena kunci AI tidak aman ditaruh di sini.'} Salin perintahnya, tempel di Claude, lalu tempel jawabannya ke kotak draf.</p>`}
<p class="redup">Yang dikirim hanya rumusan CPL dan CPMK, bobot, rekap kelas, dan catatan Anda. Nomor dan nilai per mahasiswa tidak ikut. Jangan menulis nama mahasiswa di catatan.</p>
<details><summary>Lihat perintah lengkap</summary><pre data-perintah>${aman(ASISTEN.perintah(m, p))}</pre></details></div>
<div class="tumpuk"><label>Draf<textarea id="ai-hasil" rows="18" data-m="hasil" placeholder="${sample ? 'Draf akan muncul di sini dan bisa Anda ubah.' : 'Tempel jawaban Claude di sini.'}">${aman(p.hasil)}</textarea></label>
<div class="aksi" style="margin:0">${p.tugas === 'tindak' ? '<button class="tombol" data-aksi="masukkan">Masukkan ke tindak lanjut</button>' : ''}<button class="teks" data-aksi="salin-hasil">Salin draf</button></div></div></div></section>
<section><h2>Pemeriksaan otomatis</h2><p class="redup">Memakai aturan tetap, tanpa AI.</p>${temuan(m)}</section>`;
    },

    pengaturan(m) {
      const total = OBE.bobotTotal(m);
      return `<section><h2>Batas dan target</h2><p class="redup">Kedua angka ini perlu ditetapkan prodi. File contoh memakai ambang 50, sedangkan RPS menulis ketuntasan 60.</p>
<div class="kisi2"><label>Nilai minimal lulus CPMK dan CPL<input id="atur-ambang" type="number" min="0" max="100" data-atur="ambang" value="${m.ambang}"></label><label>Target mahasiswa lulus (%)<input id="atur-target" type="number" min="0" max="100" data-atur="target" value="${m.target}"></label><label>Tahun akademik<input id="atur-tahun" data-atur="tahun" value="${aman(m.tahun)}"></label></div></section>
<section><h2>Bobot penilaian (%)</h2><p class="redup">Isi bobot setiap komponen untuk CPMK yang diukurnya. Jumlah seluruhnya harus 100.</p>
<div class="gulir"><table class="isian"><thead><tr><th>CPMK</th>${m.komponen.map((k) => `<th>${aman(k.nama)}</th>`).join('')}<th class="a">Total</th></tr></thead><tbody>${m.cpmk.map((c) => `<tr><td><b>${aman(c.kode)}</b></td>${m.komponen.map((k) => `<td><input inputmode="decimal" id="bobot-${aman(c.kode)}-${aman(k.id)}" data-bobot="${aman(c.kode)}" data-komp="${aman(k.id)}" value="${OBE.bobot(m, c.kode, k.id) || ''}" placeholder="0" aria-label="Bobot ${aman(k.nama)} untuk ${aman(c.kode)}"></td>`).join('')}<td class="a">${desimal(OBE.bobotCpmk(m, c.kode), 2)}</td></tr>`).join('')}</tbody>
<tfoot><tr><th>Total</th>${m.komponen.map((k) => `<td><span class="jml">${desimal(OBE.bobotKomponen(m, k.id), 2)}</span></td>`).join('')}<td class="a${total === 100 ? '' : ' rendah'}">${desimal(total, 2)}</td></tr></tfoot></table></div>
<label class="centang" style="margin-top:24px"><input type="checkbox" id="atur-pisah"${m.pisah ? ' checked' : ''}><span><b>Pisahkan nilai komponen yang mengukur beberapa CPMK.</b> ${server ? 'Misalnya, nilai UAS dihitung terpisah untuk setiap CPMK dari soal yang mengukurnya, sehingga capaian keduanya bisa dibedakan.' : 'Misalnya, UAS diisi dua nilai, satu per CPMK, sehingga capaian keduanya bisa dibedakan. Saat diaktifkan, nilai lama disalin ke setiap bagian; saat dimatikan, bagian-bagiannya digabung menjadi rerata berbobot.'}</span></label></section>
<section><h2>Pemeriksaan bobot dan pemetaan</h2>${temuan(m)}</section>
<section><h2>CPL dan CPMK</h2><div class="gulir"><table><thead><tr><th>Kode</th><th>Rumusan</th><th>Mendukung</th></tr></thead><tbody>${m.cpmk.map((c) => `<tr><th>${aman(c.kode)}</th><td style="min-width:240px">${aman(c.isi)}</td><td>${aman(c.cpl.join(', '))}</td></tr>`).join('')}${m.cpl.map((l) => `<tr><th>${aman(l.kode)}</th><td>${aman(l.isi)}</td><td>${aman(l.aspek)}</td></tr>`).join('')}</tbody></table></div></section>
<section><h2>Mata kuliah</h2><p class="redup">${server ? 'Unggah file template Rekap Capaian CPL-CPMK untuk mengganti CPL, CPMK, komponen, dan bobot mata kuliah ini.' : 'Unggah file template Rekap Capaian CPL-CPMK untuk menambah mata kuliah lain.'}</p><div class="aksi"><button class="tombol" data-aksi="unggah">Unggah file mata kuliah</button>${data.mk.length > 1 ? `<button class="teks" data-aksi="hapus-mk">Hapus ${aman(m.nama)}</button>` : ''}${server ? '' : '<button class="teks" data-aksi="awal">Kembalikan semua ke contoh awal</button>'}</div></section>`;
    },
  };

  const daftarTemuan = () => (server?.temuan.length ? `<h3 style="margin-top:28px">Yang masih kurang</h3><ul class="periksa">${server.temuan.map((t) => `<li>${aman(t)}</li>`).join('')}</ul>` : '');
  const statusTeks = (m, x, kol) => { const s = OBE.status(m, x, kol); return s && s !== 'OK' ? `<span class="rendah">${s}</span>` : s === 'OK' ? 'Lengkap' : ''; };
  const statusCapai = (x) => (x.capai === null ? 'Belum ada data' : x.capai ? 'Mencapai target' : 'Di bawah target');
  const temuan = (m) => { const t = OBE.periksa(m); return t.length ? `<ul class="periksa">${t.map((x) => `<li>${x.berat ? '<span class="rendah">Perlu diperbaiki:</span> ' : ''}${aman(x.teks)}</li>`).join('')}</ul>` : '<p>Tidak ada masalah yang ditemukan.</p>'; };

  const gambar = () => {
    const t = tab();
    if (!mk().cpmk.length) {
      $('[data-judul]').innerHTML = `<div><h1>${aman(mk().nama)}</h1></div>`;
      $('[data-panel]').innerHTML = '<section><h2>CPL dan CPMK belum diisi</h2><p class="redup">Unggah file template Rekap Capaian CPL-CPMK mata kuliah ini. CPL, CPMK, komponen, dan bobotnya terbaca otomatis.</p><button class="tombol" data-aksi="unggah">Unggah file Excel</button></section>';
      return;
    }
    judul();
    $('[data-tab]').innerHTML = Object.entries(TAB).map(([k, n]) => `<a href="#${k}"${k === t ? ' aria-current="page"' : ''}>${n}</a>`).join('');
    const aktif = $('[data-tab] [aria-current]');
    aktif.parentElement.scrollLeft = aktif.offsetLeft - 24;
    $('[data-panel]').innerHTML = panel[t](mk());
  };

  const salin = async (teks, pesan) => {
    try { await navigator.clipboard.writeText(teks); kabar(pesan); } catch { kabar('Browser menolak menyalin. Pilih teksnya lalu salin manual.', { galat: true }); }
  };
  const tsv = (baris) => baris.map((b) => b.map((v) => (typeof v === 'number' ? desimal(v, 2).replace(/\./g, '') : String(v ?? '').replace(/\s+/g, ' '))).join('\t')).join('\n');
  const nomorBaru = (m) => { const n = Math.max(0, ...m.nilai.map((x) => Number(x.no.match(/^Mhs-(\d+)$/i)?.[1] || 0))) + 1; return `Mhs-${String(n).padStart(3, '0')}`; };

  const jalankan = async () => {
    if (batal) { batal.abort(); return; }
    const kendali = batal = new AbortController();
    minta.hasil = '';
    kabar('');
    gambar();
    const isi = (t) => { minta.hasil = t; const e = $('#ai-hasil'); if (e) e.value = t; };
    try {
      const h = await sample(ASISTEN.perintah(mk(), minta), { signal: kendali.signal, onText: ({ text }) => isi(text) });
      isi(h.text);
      if (h.truncated) kabar('Draf terpotong karena terlalu panjang. Persempit permintaannya lewat catatan.', { galat: true });
    } catch (e) {
      if (e?.text) isi(e.text);
      if (e?.code === 'not_granted') { sample = null; kabar('Izin memakai Claude tidak diberikan. Anda masih bisa menyalin perintahnya.', { galat: true }); }
      else if (!kendali.signal.aborted) kabar(e?.pesan || (e?.code === 'rate_limited' ? 'Batas pemakaian Claude tercapai. Coba lagi beberapa saat lagi.' : 'Draf gagal dibuat. Coba sekali lagi.'), { galat: true });
    }
    batal = null;
    if (tab() === 'asisten') gambar();
  };

  const aksi = {
    unggah: () => $('#berkas').click(),
    urung: () => { data = JSON.parse(sebelum); simpan(); gambar(); kabar('Perubahan terakhir sudah diurungkan.'); },
    tambah: () => { const m = mk(); m.nilai.push({ no: nomorBaru(m), n: {} }); simpan(); gambar(); $('.isian tbody tr:last-child [data-k="0"]')?.focus(); },
    hapus: (b) => { const m = mk(); const i = Number(b.dataset.i); ubah(`${m.nilai[i].no} dihapus.`, () => m.nilai.splice(i, 1)); },
    kosong: () => ubah('Semua nilai dikosongkan. Nomor mahasiswa tetap ada.', () => { const m = mk(); m.nilai.forEach((x) => { x.n = {}; }); m.contoh = false; }),
    contoh: () => ubah('Nilai contoh dipakai kembali.', () => { const m = mk(); m.nilai = salinan(OBE_CONTOH.nilai); m.contoh = true; if (m.pisah) { m.pisah = false; OBE.aturPisah(m, true); } }),
    awal: () => ubah('Semua dikembalikan ke contoh awal.', () => { data = { aktif: OBE_CONTOH.id, mk: [salinan(OBE_CONTOH)] }; }),
    'hapus-mk': () => { const m = mk(); ubah(`${m.nama} dihapus dari browser ini.`, () => { data.mk = data.mk.filter((x) => x !== m); data.aktif = data.mk[0].id; }); },
    'salin-mhs': () => { const m = mk(); const k = [...m.cpmk, ...m.cpl].map((x) => x.kode); salin(tsv([['No Mhs', ...k, 'Nilai akhir'], ...OBE.rekap(m).hasil.map((h) => [h.no, ...k.map((c) => h.nilai[c]), h.akhir])]), 'Tabel disalin. Tempel di Excel.'); },
    'salin-inti': () => { const m = mk(); const h = new Map(OBE.rekap(m).hasil.map((x) => [x.no, x])); salin(tsv(m.nilai.map((x) => m.cpmk.map((c) => h.get(x.no)?.nilai[c.kode] ?? ''))), `Kolom ${m.cpmk.map((c) => c.kode).join(', ')} disalin tanpa judul, urut sesuai nomor mahasiswa. Tempel sebagai nilai di 00-INTI.`); },
    'salin-borang': () => { const r = OBE.rekap(mk()); salin(tsv([['Capaian', 'Rumusan', 'Mata Kuliah', 'Lulus dari Total', 'Persen Lulus', 'Status'], ...[...r.cpmk, ...r.cpl].map((x) => [x.kode, x.isi, mk().nama, `${x.lulus} dari ${x.total}`, x.persen === null ? '' : `${desimal(x.persen)}%`, statusCapai(x)])]), 'Tabel borang disalin.'); },
    'salin-perintah': () => salin(ASISTEN.perintah(mk(), minta), sample ? 'Perintah disalin.' : 'Perintah disalin. Tempel di Claude, lalu tempel jawabannya ke kotak draf.'),
    'salin-hasil': () => (minta.hasil ? salin(minta.hasil, 'Draf disalin.') : kabar('Belum ada draf untuk disalin.', { galat: true })),
    draf: (b) => { Object.assign(minta, { tugas: 'tindak', kode: b.dataset.kode, hasil: '', catatan: '' }); location.hash = 'asisten'; },
    jalankan,
    masukkan: () => {
      const u = ASISTEN.uraiTindak(minta.hasil);
      if (!u) { kabar('Draf harus memuat bagian PENYEBAB dan RENCANA agar bisa dimasukkan.', { galat: true }); return; }
      const m = mk();
      if (OBE.rekap(m)[/^CPMK/i.test(minta.kode) ? 'cpmk' : 'cpl'].find((x) => x.kode === minta.kode)?.capai !== false) { kabar(`${minta.kode} tidak berada di bawah target, jadi tidak perlu tindak lanjut.`, { galat: true }); return; }
      sebelum = JSON.stringify(data);
      m.tindak[minta.kode] = { ...m.tindak[minta.kode], ...u };
      simpan();
      pesanPindah = [`Draf untuk ${minta.kode} dimasukkan. Periksa dan ubah sebelum dipakai.`, { urung: true }];
      location.hash = 'borang';
    },
  };
  let pesanPindah = null;

  document.addEventListener('click', (e) => { const b = e.target.closest('[data-aksi]'); if (b) aksi[b.dataset.aksi](b); });

  const tulisNilai = (m, i, k, teks) => {
    const kol = OBE.kolom(m);
    const x = m.nilai[i];
    if (k < 0) { x.no = teks.trim(); return; }
    const v = BERKAS.angkaTeks(teks);
    if (v === undefined) delete x.n[kol[k].id]; else x.n[kol[k].id] = v;
  };

  document.addEventListener('input', (e) => {
    const t = e.target;
    const m = mk();
    if (t.dataset.k) {
      const tr = t.closest('tr');
      const i = Number(tr.dataset.b);
      tulisNilai(m, i, Number(t.dataset.k), t.value);
      if (t.dataset.k !== '-1') t.setAttribute('aria-invalid', String(t.value.trim() !== '' && !OBE.sah(OBE.angka(BERKAS.angkaTeks(t.value)))));
      tr.querySelector('[data-status]').innerHTML = statusTeks(m, m.nilai[i], OBE.kolom(m));
      judul();
      simpan();
    } else if (t.dataset.tl) {
      (m.tindak[t.dataset.tl] ||= {})[t.dataset.f] = t.value;
      simpan();
    } else if (t.dataset.m) {
      minta[t.dataset.m] = t.value;
      if (t.dataset.m === 'catatan') $('[data-perintah]').textContent = ASISTEN.perintah(m, minta);
    }
  });

  document.addEventListener('change', (e) => {
    const t = e.target;
    const m = mk();
    const ulang = () => { simpan(); const id = document.activeElement?.id; gambar(); if (id) document.getElementById(id)?.focus(); };
    if (t.id === 'pilih-mk') { data.aktif = t.value; minta.hasil = ''; kabar(''); ulang(); }
    else if (t.id === 'atur-pisah') { const pisah = t.checked; ubah(pisah ? 'Nilai dipisah per CPMK. Sesuaikan nilainya di Isi nilai.' : 'Nilai digabung kembali per komponen.', () => aturPisah(m, pisah)); }
    else if (t.dataset.atur) {
      if (t.dataset.atur === 'tahun') m.tahun = t.value;
      else if (OBE.sah(OBE.angka(t.value))) m[t.dataset.atur] = Number(t.value);
      setTimeout(ulang);
    } else if (t.dataset.bobot) {
      const v = OBE.angka(BERKAS.angkaTeks(t.value)) ?? 0;
      if (OBE.sah(v)) {
        // Bobot dapat mengubah susunan kolom terpisah, jadi nilainya digabung dulu lalu dipisah lagi.
        const pisah = m.pisah;
        aturPisah(m, false);
        (m.bobot[t.dataset.bobot] ||= {})[t.dataset.komp] = v;
        aturPisah(m, pisah);
      }
      setTimeout(ulang);
    } else if (['tugas', 'kode', 'komponen'].includes(t.dataset.m)) { if (t.dataset.m === 'tugas') minta.hasil = ''; ulang(); }
    else if (t.id === 'berkas' && t.files[0]) { unggah(t.files[0]).finally(() => { t.value = ''; }); }
  });

  // Tempel blok sel dari Excel, dan pindah baris dengan Enter atau panah.
  document.addEventListener('paste', (e) => {
    const t = e.target;
    const teks = e.clipboardData?.getData('text/plain') || '';
    if (!t.dataset?.k || !/[\t\n]/.test(teks.trim())) return;
    e.preventDefault();
    const m = mk();
    const awal = Number(t.closest('tr').dataset.b);
    const baris = teks.replace(/\r/g, '').replace(/\n+$/, '').split('\n').map((b) => b.split('\t'));
    const batas = OBE.kolom(m).length;
    if (awal === 0 && baris.length >= m.nilai.length) m.contoh = false;
    ubah(`${baris.length} baris ditempel.`, () => baris.forEach((b, i) => {
      if (!m.nilai[awal + i]) m.nilai.push({ no: nomorBaru(m), n: {} });
      b.forEach((v, j) => { const k = Number(t.dataset.k) + j; if (k < batas) tulisNilai(m, awal + i, k, v); });
    }));
  });
  document.addEventListener('keydown', (e) => {
    const t = e.target;
    const arah = { Enter: 1, ArrowDown: 1, ArrowUp: -1 }[e.key];
    if (!t.dataset?.k || !arah) return;
    e.preventDefault();
    $(`tr[data-b="${Number(t.closest('tr').dataset.b) + arah}"] [data-k="${t.dataset.k}"]`)?.focus();
  });

  const unggah = async (f) => {
    try {
      const lembar = await BERKAS.baca(f);
      const baru = BERKAS.ambilMataKuliah(lembar);
      if (server) {
        if (!baru) { kabar('Berkas ini bukan template Rekap Capaian CPL-CPMK.', { galat: true }); return; }
        const { id, nama, nilai, tindak, contoh, pisah, ...susunan } = baru;
        ubah(`CPL, CPMK, dan bobot dari ${nama} dipakai untuk ${mk().nama}.`, () => Object.assign(mk(), susunan));
        return;
      }
      const lama = baru ? data.mk.find((x) => x.id === baru.id) : mk();
      const tujuan = baru || lama;
      if (lama && baru) { baru.tindak = lama.tindak; }
      const hasil = BERKAS.ambilNilai(lembar, OBE.kolom(tujuan));
      if (!baru && !hasil) { kabar(`Kolom nilai tidak ditemukan. Berkas perlu baris judul berisi: No Mhs, ${OBE.kolom(tujuan).map((k) => k.nama).join(', ')}.`, { galat: true }); return; }
      const n = hasil?.nilai.length || 0;
      if (!baru && !n) { kabar('Berkas terbaca, tetapi belum ada nilai di dalamnya.', { galat: true }); return; }
      const ket = [baru && `Susunan ${baru.nama} terbaca.`, n ? `${n} mahasiswa dimasukkan.` : lama ? 'Berkas belum berisi nilai, jadi nilai yang ada dipertahankan.' : 'Berkas belum berisi nilai.', n && hasil.hilang.length ? `Kolom tidak ditemukan: ${hasil.hilang.join(', ')}.` : ''].filter(Boolean).join(' ');
      ubah(ket, () => {
        if (n) { tujuan.nilai = hasil.nilai; tujuan.contoh = false; }
        if (baru) {
          if (lama && !n) {
            OBE.aturPisah(lama, false);
            baru.nilai = lama.nilai; baru.contoh = lama.contoh;
          }
          if (lama) data.mk[data.mk.indexOf(lama)] = baru; else data.mk.push(baru);
          data.aktif = baru.id;
        }
      });
    } catch (e) { kabar(e instanceof Error && /Berkas/.test(e.message) ? e.message : 'Berkas tidak bisa dibaca. Simpan ulang sebagai .xlsx, lalu coba lagi.', { galat: true }); }
  };

  addEventListener('hashchange', () => {
    if (location.hash === '#isi') return;
    kabar(...(pesanPindah || ['']));
    pesanPindah = null;
    gambar();
    if (scrollY > $('.tab').offsetTop) scrollTo(0, $('.tab').offsetTop);
  });
  gambar();
  (server ? Promise.resolve(server.ai) : ASISTEN.sambung()).then((s) => { sample = s; if (s && tab() === 'asisten') gambar(); });
})();
