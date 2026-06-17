(function () {
    'use strict';

    // Sidebar toggle (mobile)
    var toggle = document.querySelector('.sidebar-toggle');
    var sidebar = document.querySelector('.sidebar');
    var backdrop = document.querySelector('.sidebar-backdrop');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            if (backdrop) backdrop.classList.toggle('show');
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }

    // Auto-dismiss flash alerts
    setTimeout(function () {
        document.querySelectorAll('.auto-dismiss').forEach(function (el) {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 400);
        });
    }, 4500);

    // Confirm delete forms
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Live preview of branding colors on settings page
    var colorInputs = document.querySelectorAll('[data-css-var]');
    colorInputs.forEach(function (input) {
        input.addEventListener('input', function () {
            document.documentElement.style.setProperty(input.dataset.cssVar, input.value);
        });
    });

    // Geolocation capture for attendance
    window.captureGeo = function (latField, lngField, cb) {
        if (!navigator.geolocation) {
            if (cb) cb(false, 'Geolocation not supported by this browser.');
            return;
        }
        navigator.geolocation.getCurrentPosition(function (pos) {
            if (latField) document.getElementById(latField).value = pos.coords.latitude;
            if (lngField) document.getElementById(lngField).value = pos.coords.longitude;
            if (cb) cb(true, pos.coords);
        }, function (err) {
            if (cb) cb(false, err.message);
        }, { enableHighAccuracy: true, timeout: 10000 });
    };

    // Simple webcam capture for face/field attendance
    window.startCamera = function (videoId) {
        var video = document.getElementById(videoId);
        if (!video || !navigator.mediaDevices) return;
        navigator.mediaDevices.getUserMedia({ video: true }).then(function (stream) {
            video.srcObject = stream;
            video.play();
            video._stream = stream;
        }).catch(function () {
            video.insertAdjacentHTML('afterend', '<div class="text-danger small mt-1">Camera not available.</div>');
        });
    };
    window.snapPhoto = function (videoId, canvasId, inputId, previewId) {
        var video = document.getElementById(videoId);
        var canvas = document.getElementById(canvasId);
        if (!video || !canvas) return;
        canvas.width = video.videoWidth || 320;
        canvas.height = video.videoHeight || 240;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        var data = canvas.toDataURL('image/jpeg', 0.8);
        if (inputId) document.getElementById(inputId).value = data;
        if (previewId) {
            var prev = document.getElementById(previewId);
            prev.src = data; prev.style.display = 'block';
        }
        if (video._stream) { video._stream.getTracks().forEach(function (t) { t.stop(); }); }
    };
})();
