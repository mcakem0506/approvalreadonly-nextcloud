const path = require('path')
module.exports = {
 entry: './src/file-actions.js',
 output: { path: path.resolve(__dirname, 'js'), filename: 'file-actions.js' },
 mode: 'production',
}
