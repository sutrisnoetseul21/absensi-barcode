<script>
    // Realtime Clock
    function updateClock() {
        const el = document.getElementById('jam-sekarang');
        if (el) el.textContent = new Date().toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
    }
    updateClock();
    setInterval(updateClock, 1000);
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.querySelector('.guru-slider') && typeof Swiper !== 'undefined') {
            new Swiper('.guru-slider', {
                slidesPerView: 1,
                spaceBetween: 30,
                loop: false,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                }
            });
        }
    });
</script>

@livewireScripts
