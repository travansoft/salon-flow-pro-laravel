<dialog class="shot-dialog" id="shot-dialog" aria-label="Larger screenshot">
    <button type="button" class="shot-close" aria-label="Close">&#215;</button>
    <div class="shot-scroll">
        <img alt="">
    </div>
</dialog>
<script>
    (function () {
        var dialog = document.getElementById('shot-dialog');
        var large = dialog.querySelector('img');

        document.querySelectorAll('.shot-open').forEach(function (button) {
            button.addEventListener('click', function () {
                var shot = button.querySelector('img');

                if (!dialog.showModal) {
                    window.open(button.dataset.full, '_blank');

                    return;
                }

                // Browsers without WebP fall back to the PNG.
                large.onerror = function () {
                    large.onerror = null;
                    large.src = shot.src;
                };
                large.alt = shot.alt;
                large.width = shot.width;
                large.height = shot.height;
                large.src = button.dataset.full;
                dialog.classList.toggle('shot-dialog-wide', button.classList.contains('shot-screen'));
                dialog.showModal();
            });
        });

        dialog.addEventListener('click', function (event) {
            if (event.target !== large) {
                dialog.close();
            }
        });

        var track = document.getElementById('shots-track');

        if (!track) {
            return;
        }

        var slides = track.children;
        var position = document.getElementById('shots-position');

        function current() {
            return Math.round(track.scrollLeft / track.clientWidth);
        }

        function show(index) {
            var target = Math.max(0, Math.min(slides.length - 1, index));

            track.scrollTo({ left: target * track.clientWidth, behavior: 'smooth' });
        }

        document.querySelectorAll('[data-slide]').forEach(function (button) {
            button.addEventListener('click', function () {
                show(current() + Number(button.dataset.slide));
            });
        });

        track.addEventListener('keydown', function (event) {
            var step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];

            if (step && track.scrollWidth > track.clientWidth) {
                event.preventDefault();
                show(current() + step);
            }
        });

        track.addEventListener('scroll', function () {
            if (track.clientWidth) {
                position.textContent = (current() + 1) + ' of ' + slides.length;
            }
        }, { passive: true });
    })();
</script>
