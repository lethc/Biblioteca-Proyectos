{{-- El aviso de Livewire está en inglés y no se puede traducir de otra forma. --}}
<script>
    let avisado = false

    document.addEventListener('livewire:init', () => {
        Livewire.interceptRequest(({ onError }) => onError(({ response, preventDefault }) => {
            if (response?.status !== 419) return

            preventDefault()

            if (avisado) return

            avisado = true

            if (confirm('Tu sesión ha caducado y no se ha guardado lo último.\n\nSi has escrito algo largo, cancela y cópialo antes. ¿Recargar la página?')) {
                window.location.reload()
            }
        }))
    })
</script>
