const fs = require('fs');
const path = require('path');
const pdf = require('pdf-parse');

const pdfPath = 'd:\\chrome\\Project final 01.pdf';
const outputPath = path.join(__dirname, 'pdf_content.txt');

console.log('Reading PDF from:', pdfPath);

if (!fs.existsSync(pdfPath)) {
    console.error('Error: PDF file does not exist at ' + pdfPath);
    process.exit(1);
}

const dataBuffer = fs.readFileSync(pdfPath);

pdf(dataBuffer).then(function(data) {
    console.log('PDF parsed successfully. Total pages:', data.numpages);
    fs.writeFileSync(outputPath, data.text, 'utf8');
    console.log('Text content written to:', outputPath);
}).catch(err => {
    console.error('Error parsing PDF:', err);
    process.exit(1);
});
