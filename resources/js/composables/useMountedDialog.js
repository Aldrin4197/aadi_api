import { onBeforeUnmount, onMounted, ref } from 'vue';

export function useMountedDialog({ restoreFocus = false } = {}) {
    const dialog = ref(null);
    let previousOverflow;
    let opener;

    onMounted(() => {
        if (restoreFocus) opener = document.activeElement;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        dialog.value.showModal();
    });

    onBeforeUnmount(() => {
        dialog.value?.close();
        document.body.style.overflow = previousOverflow;
        opener?.focus?.();
    });

    return dialog;
}
