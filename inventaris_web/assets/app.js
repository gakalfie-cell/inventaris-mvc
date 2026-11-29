/* =====================================================================
   Sistem Inventaris Kelas — UI interactions
   - Tema terang/gelap (localStorage)
   - Modal tambah/edit
   - Modal konfirmasi hapus
   - Toast notifikasi
   ===================================================================== */
(function () {
    'use strict';

    var $  = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    var app = window.__APP__ || { autoOpen: false, mode: 'add', editId: 0, flash: { success: null, error: null } };

    /* ---------------- Modal form ---------------- */
    var formModal = $('#formModal');
    var deleteModal = $('#deleteModal');
    var form = $('#barangForm');
    var titleEl = $('#modalTitle');
    var submitBtn = $('#submitBtn');

    function lockScroll()   { document.body.classList.add('modal-open'); }
    function unlockScroll() {
        if (!formModal.classList.contains('open') && !deleteModal.classList.contains('open')) {
            document.body.classList.remove('modal-open');
        }
    }

    function openForm() {
        formModal.classList.add('open');
        formModal.setAttribute('aria-hidden', 'false');
        lockScroll();
        window.setTimeout(function () {
            var f = $('#f-kode');
            if (f) { f.focus(); }
        }, 60);
    }

    function closeForm() {
        formModal.classList.remove('open');
        formModal.setAttribute('aria-hidden', 'true');
        unlockScroll();
    }

    function setMode(mode, id) {
        if (mode === 'edit') {
            form.setAttribute('action', 'index.php?action=update&id=' + id);
            titleEl.textContent = 'Edit Barang';
            submitBtn.textContent = 'Simpan Perubahan';
        } else {
            form.setAttribute('action', 'index.php?action=store');
            titleEl.textContent = 'Tambah Barang';
            submitBtn.textContent = 'Simpan Barang';
        }
    }

    function clearFields() {
        $('#f-kode').value = '';
        $('#f-nama').value = '';
        $('#f-kategori').value = '';
        $('#f-jumlah').value = 0;
        $('#f-stok').value = 1;
        $('#f-tanggal').value = '';
        $('#f-keterangan').value = '';
        $$('input[name="kondisi"]').forEach(function (r) { r.checked = false; });
    }

    function fillFromButton(btn) {
        var d = btn.dataset;
        $('#f-kode').value = d.kode || '';
        $('#f-nama').value = d.nama || '';
        $('#f-kategori').value = d.kategori || '';
        $('#f-jumlah').value = (d.jumlah !== undefined && d.jumlah !== '') ? d.jumlah : 0;
        $('#f-stok').value = (d.stok !== undefined && d.stok !== '') ? d.stok : 1;
        $('#f-tanggal').value = d.tanggal || '';
        $('#f-keterangan').value = d.keterangan || '';
        $$('input[name="kondisi"]').forEach(function (r) {
            r.checked = (r.value === d.kondisi);
        });
        setMode('edit', d.id);
        openForm();
    }

    var addBtn = $('#addBtn');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            clearFields();
            setMode('add');
            openForm();
        });
    }

    $$('.edit-btn').forEach(function (b) {
        b.addEventListener('click', function () { fillFromButton(b); });
    });

    $$('[data-close-modal]').forEach(function (el) {
        el.addEventListener('click', closeForm);
    });

    /* ---------------- Modal hapus ---------------- */
    var deleteName = $('#deleteName');
    var deleteConfirm = $('#deleteConfirm');

    function openDelete(id, name) {
        deleteName.textContent = name || 'barang ini';
        deleteConfirm.setAttribute('href', 'index.php?action=delete&id=' + id);
        deleteModal.classList.add('open');
        deleteModal.setAttribute('aria-hidden', 'false');
        lockScroll();
    }

    function closeDelete() {
        deleteModal.classList.remove('open');
        deleteModal.setAttribute('aria-hidden', 'true');
        unlockScroll();
    }

    $$('.delete-btn').forEach(function (b) {
        b.addEventListener('click', function () { openDelete(b.dataset.id, b.dataset.nama); });
    });

    $$('[data-close-delete]').forEach(function (el) {
        el.addEventListener('click', closeDelete);
    });

    /* ---------------- Esc untuk menutup ---------------- */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (formModal.classList.contains('open')) { closeForm(); }
            if (deleteModal.classList.contains('open')) { closeDelete(); }
        }
    });

    /* ---------------- Toast ---------------- */
    var toastBox = $('#toastContainer');

    function toast(type, msg) {
        if (!msg || !toastBox) { return; }
        var el = document.createElement('div');
        el.className = 'toast ' + (type === 'error' ? 'error' : 'success');

        var span = document.createElement('span');
        span.className = 'toast-msg';
        span.textContent = msg;

        var btn = document.createElement('button');
        btn.className = 'toast-close';
        btn.setAttribute('aria-label', 'Tutup');
        btn.innerHTML = '&times;';

        el.appendChild(span);
        el.appendChild(btn);
        toastBox.appendChild(el);

        function remove() {
            el.classList.add('hide');
            window.setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 220);
        }
        btn.addEventListener('click', remove);
        window.setTimeout(remove, 4500);
    }

    /* ---------------- Init ---------------- */
    function init() {
        if (app.flash) {
            if (app.flash.success) { toast('success', app.flash.success); }
            if (app.flash.error)   { toast('error', app.flash.error); }
        }

        if (app.autoOpen) {
            setMode(app.mode, app.editId);
            openForm();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
