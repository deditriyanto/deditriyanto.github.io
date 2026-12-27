document.addEventListener('submit', (e) => {
  const tanya = e.target.dataset.yakin;
  if (tanya && !confirm(tanya)) e.preventDefault();
});
