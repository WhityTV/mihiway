(function () {
    var input = document.getElementById('media_input');
    var gallery = document.getElementById('preview_gallery');
    var form = document.getElementById('create_form');
    var errorBox = document.getElementById('upload_error');
    var tmpUrl = '../../uploads/tmp/';

    // One entry per successfully uploaded file: {token, mediaType, file}.
    // Initial state comes from the session, so uploads survive a validation error.
    var media = JSON.parse(gallery.dataset.media || '[]');

    function mihiwaySmartFit(img) {
        var threshold = 1.4;
        function check() {
            if (!img.naturalWidth || !img.naturalHeight) { return; }
            var ratio = img.naturalWidth / img.naturalHeight;
            img.classList.toggle('fit_contain', ratio > threshold || ratio < 1 / threshold);
        }
        if (img.complete) { check(); } else { img.addEventListener('load', check); }
    }

    function showError(message) {
        errorBox.textContent = message || '';
        errorBox.style.display = message ? 'block' : 'none';
    }

    function renderGallery() {
        gallery.innerHTML = '';
        media.forEach(function (entry) {
            var item = document.createElement('div');
            item.className = 'preview_gallery_item';

            if (entry.pending) {
                item.classList.add('preview_gallery_item_pending');
                item.appendChild(document.createElement('span'));
            } else if (entry.mediaType === 'video') {
                var video = document.createElement('video');
                video.src = tmpUrl + entry.file;
                video.muted = true;
                video.preload = 'metadata';
                item.appendChild(video);

                var playIcon = document.createElement('span');
                playIcon.className = 'preview_play_icon';
                playIcon.innerHTML = '&#9658;';
                item.appendChild(playIcon);
            } else {
                var img = document.createElement('img');
                img.src = tmpUrl + entry.file;
                mihiwaySmartFit(img);
                item.appendChild(img);
            }

            if (!entry.pending) {
                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'preview_gallery_remove';
                removeBtn.setAttribute('aria-label', 'remove');
                removeBtn.innerHTML = '&times;';
                removeBtn.addEventListener('click', function () {
                    removeEntry(entry);
                });
                item.appendChild(removeBtn);
            }

            gallery.appendChild(item);
        });
    }

    function removeEntry(entry) {
        var body = new FormData();
        body.append('action', 'delete');
        body.append('token', entry.token);

        fetch('upload_media.php', { method: 'POST', body: body })
            .then(function () {
                media = media.filter(function (m) { return m !== entry; });
                renderGallery();
            });
    }

    function uploadFile(file) {
        var entry = { pending: true };
        media.push(entry);
        renderGallery();

        var body = new FormData();
        body.append('media', file);

        return fetch('upload_media.php', { method: 'POST', body: body })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data.ok) {
                    media = media.filter(function (m) { return m !== entry; });
                    showError(data.error);
                } else {
                    delete entry.pending;
                    entry.token = data.token;
                    entry.mediaType = data.media_type;
                    entry.file = data.file;
                }
                renderGallery();
            })
            .catch(function () {
                media = media.filter(function (m) { return m !== entry; });
                showError('Upload failed');
                renderGallery();
            });
    }

    renderGallery();

    input.addEventListener('change', function (e) {
        showError('');
        var picked = Array.prototype.slice.call(e.target.files);
        input.value = '';
        // Sequentially, so the server sees them in the order they were picked
        picked.reduce(function (chain, file) {
            return chain.then(function () { return uploadFile(file); });
        }, Promise.resolve());
    });

    form.addEventListener('submit', function () {
        // Hand the final order over to PHP as hidden fields
        form.querySelectorAll('input[name="media_order[]"]').forEach(function (old) {
            old.remove();
        });
        media.forEach(function (entry) {
            if (entry.pending) { return; }
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'media_order[]';
            hidden.value = entry.token;
            form.appendChild(hidden);
        });
    });
})();
