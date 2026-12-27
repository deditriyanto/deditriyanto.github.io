// Mengubah NIM menjadi sidik (PBKDF2), supaya NIM tidak tertulis langsung di repositori publik.
// Ini hanya tirai: NIM polanya mudah ditebak, dan isi mata kuliah tetap terbaca di isi.js.
const rapiNim = (t) => String(t).replace(/\s/g, '').toUpperCase();
const sidikNim = async (nim, garam) => {
  const kode = new TextEncoder();
  const kunci = await crypto.subtle.importKey('raw', kode.encode(rapiNim(nim)), 'PBKDF2', false, ['deriveBits']);
  const bit = await crypto.subtle.deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt: kode.encode(garam), iterations: 200000 }, kunci, 128);
  return [...new Uint8Array(bit)].map((b) => b.toString(16).padStart(2, '0')).join('');
};
