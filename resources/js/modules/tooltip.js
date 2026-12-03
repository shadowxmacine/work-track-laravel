export function initTooltips() {
    const triggers = document.querySelectorAll('[data-tooltip]');
    if (!triggers.length) return;

    const bubble = document.createElement('div');
    bubble.className = 'ui-tooltip';
    bubble.setAttribute('role', 'tooltip');
    bubble.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bubble);

    let activeTrigger = null;

    const positionBubble = (target) => {
        const rect = target.getBoundingClientRect();
        const bubbleRect = bubble.getBoundingClientRect();
        const gap = 8;

        let top = rect.top - bubbleRect.height - gap;
        if (top < 8) {
            top = rect.bottom + gap;
        }

        let left = rect.left + (rect.width - bubbleRect.width) / 2;
        left = Math.max(8, Math.min(left, window.innerWidth - bubbleRect.width - 8));

        bubble.style.top = `${top}px`;
        bubble.style.left = `${left}px`;
    };

    const show = (target) => {
        const text = target.dataset.tooltip?.trim();
        if (!text) return;

        activeTrigger = target;
        bubble.textContent = text;
        bubble.classList.add('is-visible');
        bubble.setAttribute('aria-hidden', 'false');
        positionBubble(target);
    };

    const hide = () => {
        activeTrigger = null;
        bubble.classList.remove('is-visible');
        bubble.setAttribute('aria-hidden', 'true');
    };

    triggers.forEach((el) => {
        el.addEventListener('mouseenter', () => show(el));
        el.addEventListener('focusin', () => show(el));
        el.addEventListener('mouseleave', hide);
        el.addEventListener('focusout', hide);
    });

    window.addEventListener('scroll', () => {
        if (activeTrigger) positionBubble(activeTrigger);
    }, { passive: true });
}
