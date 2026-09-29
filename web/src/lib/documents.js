import api from './api'

export function fetchCategories() {
  return api.get('/categories').then((res) => res.data.data)
}

export function fetchDocuments(params = {}) {
  return api.get('/documents', { params }).then((res) => res.data)
}

export function fetchDocumentSummary() {
  return api.get('/documents/summary').then((res) => res.data.data)
}

export function createDocument(payload) {
  return api.post('/documents', payload).then((res) => res.data.data)
}

export function updateDocument(id, payload) {
  return api.put(`/documents/${id}`, payload).then((res) => res.data.data)
}

export function deleteDocument(id) {
  return api.delete(`/documents/${id}`)
}

export function renewDocument(id, expiryDate) {
  return api.post(`/documents/${id}/renew`, { expiry_date: expiryDate }).then((res) => res.data.data)
}

export function fetchTrashedDocuments() {
  return api.get('/documents/trashed').then((res) => res.data)
}

export function restoreDocument(id) {
  return api.post(`/documents/${id}/restore`).then((res) => res.data.data)
}

export function fetchDocument(id) {
  return api.get(`/documents/${id}`).then((res) => res.data.data)
}

export function uploadDocumentFile(documentId, file) {
  const formData = new FormData()
  formData.append('file', file)
  return api
    .post(`/documents/${documentId}/files`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    .then((res) => res.data.data)
}

export function deleteDocumentFile(documentId, fileId) {
  return api.delete(`/documents/${documentId}/files/${fileId}`)
}

export async function openDocumentFile(documentId, fileId) {
  const response = await api.get(`/documents/${documentId}/files/${fileId}`, {
    responseType: 'blob',
  })
  const blobUrl = URL.createObjectURL(response.data)
  window.open(blobUrl, '_blank')
}