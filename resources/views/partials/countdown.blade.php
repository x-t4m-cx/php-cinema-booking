<script>
    (() => {
        const nodes = Array.from(document.querySelectorAll('[data-countdown]'));
        if (nodes.length === 0) {
            return;
        }

        const format = (seconds) => {
            const minutes = String(Math.floor(seconds / 60)).padStart(2, '0');
            const rest = String(seconds % 60).padStart(2, '0');

            return `${minutes}:${rest}`;
        };

        const left = new Map(nodes.map((node) => [node, Number(node.dataset.countdown || 0)]));

        left.forEach((seconds, node) => {
            node.textContent = format(seconds);
        });

        const timer = setInterval(() => {
            let expired = false;

            left.forEach((seconds, node) => {
                const next = Math.max(0, seconds - 1);
                left.set(node, next);
                node.textContent = format(next);

                if (next === 0) {
                    expired = true;
                }
            });

            if (expired) {
                clearInterval(timer);
                window.location.reload();
            }
        }, 1000);
    })();
</script>
