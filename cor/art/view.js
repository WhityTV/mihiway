(function () {
    var mainContainer = document.getElementById('view_main_img');
    var initialMedia = document.getElementById('view_main_media');

    function mihiwaySmartFit(img) {
        var threshold = 1.4;
        function check() {
            if (!img.naturalWidth || !img.naturalHeight) { return; }
            var ratio = img.naturalWidth / img.naturalHeight;
            img.classList.toggle('fit_contain', ratio > threshold || ratio < 1 / threshold);
        }
        if (img.complete) { check(); } else { img.addEventListener('load', check); }
    }

    if (initialMedia && initialMedia.tagName === 'IMG') { mihiwaySmartFit(initialMedia); }
    document.querySelectorAll('img.view_thumb').forEach(mihiwaySmartFit);

    // The main area switches between an img and a video element, so it gets rebuilt
    // rather than just having its src swapped.
    function setMainMedia(type, src) {
        mainContainer.innerHTML = '';
        var el;
        if (type === 'video') {
            el = document.createElement('video');
            el.controls = true;
            el.preload = 'metadata';
        } else {
            el = document.createElement('img');
            el.alt = '';
        }
        el.id = 'view_main_media';
        el.src = src;
        mainContainer.appendChild(el);
        if (type === 'image') { mihiwaySmartFit(el); }
    }

    document.querySelectorAll('.view_thumb').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            setMainMedia(thumb.getAttribute('data-type'), thumb.getAttribute('data-full'));
            document.querySelectorAll('.view_thumb').forEach(function (t) { t.classList.remove('active'); });
            thumb.classList.add('active');
        });
    });
})();
