<script setup>
defineProps({
  status: { type: String, required: true },
})

const labels = {
  expired: 'Sudah Habis',
  expiring_soon: 'Segera Habis',
  valid: 'Masih Berlaku',
  no_expiry: 'Tanpa Batas',
}

const styles = {
  expired: 'bg-red-100 text-red-700',
  expiring_soon: 'bg-yellow-100 text-yellow-700',
  valid: 'bg-green-100 text-green-700',
  no_expiry: 'bg-gray-100 text-gray-600',
}
</script>

<template>
  <span :class="['px-2 py-1 rounded-full text-xs font-medium', styles[status]]">
    {{ labels[status] }}
  </span>
</template>