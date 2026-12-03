// File actions for Nextcloud 35; bundled with @nextcloud/files 4.x.
// Both entries navigate to the existing server-validated application workflow.
// No direct permission changes take place in the Files frontend.
import { FileType, registerFileAction } from '@nextcloud/files'

const lockIcon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>'
const unlockIcon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M16 10V7"/></svg>'

function getFileId(nodes) {
  if (!Array.isArray(nodes) || nodes.length !== 1) return null
  const id = nodes[0]?.fileid
  if (id === undefined || id === null || !/^[1-9][0-9]*$/.test(String(id))) return null
  return String(id)
}
function supports({ nodes }) {
  return Array.isArray(nodes) && nodes.length === 1
    && nodes[0]?.type === FileType.File && getFileId(nodes) !== null
}
function openAction(intent, nodes) {
  const fileId = getFileId(nodes)
  if (!fileId) return false
  const url = window.OC.generateUrl('/apps/approvalreadonly')
  const search = new URLSearchParams({ fileId, intent })
  window.location.assign(url + '?' + search.toString())
  return null
}

// The Files action is synchronous. Server-side lock ownership cannot safely
// be fetched inside `enabled()`. Use one action, with authorization and the
// appropriate lock/unlock button resolved on the compact server-backed page.
registerFileAction({
  id: 'approvalreadonly-manage',
  order: 35,
  displayName: () => 'Фиксация документа…',
  iconSvgInline: () => lockIcon,
  enabled: supports,
  exec: async ({ nodes }) => openAction('manage', nodes),
})
