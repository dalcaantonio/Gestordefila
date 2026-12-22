// Funções utilitárias partilhadas
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

async function apiPost(url, dados) {
    const fd = new FormData();
    for (const k in dados) fd.append(k, dados[k]);
    const r = await fetch(url, { method: 'POST', body: fd });
    return r.json();
}
