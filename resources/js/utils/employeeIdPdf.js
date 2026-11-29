async function waitForImages(element) {
  const images = Array.from(element.querySelectorAll('img'));

  await Promise.all(images.map(async (image) => {
    if (!image.complete) {
      await new Promise((resolve, reject) => {
        const handleLoad = () => {
          image.removeEventListener('error', handleError);
          resolve();
        };
        const handleError = () => {
          image.removeEventListener('load', handleLoad);
          reject(new Error('An employee ID card image failed to load.'));
        };
        image.addEventListener('load', handleLoad, { once: true });
        image.addEventListener('error', handleError, { once: true });

        if (image.complete) {
          handleLoad();
        }
      });
    }

    if (image.naturalWidth === 0) {
      throw new Error('An employee ID card image failed to load.');
    }
  }));
}

async function captureCard(element, html2canvas) {
  const originalStyles = {
    transform: element.style.transform,
    position: element.style.position,
    inset: element.style.inset,
    backfaceVisibility: element.style.backfaceVisibility,
    transition: element.style.transition,
  };

  element.style.transform = 'none';
  element.style.position = 'relative';
  element.style.inset = 'auto';
  element.style.backfaceVisibility = 'visible';
  element.style.transition = 'none';

  try {
    const canvas = await html2canvas(element, {
      scale: 3,
      useCORS: true,
      backgroundColor: '#ffffff',
      logging: false,
    });

    return canvas.toDataURL('image/png');
  } finally {
    Object.assign(element.style, originalStyles);
  }
}

export async function downloadEmployeeIdPdf(frontCard, backCard, fileName) {
  await Promise.all([waitForImages(frontCard), waitForImages(backCard)]);

  if (document.fonts?.ready) {
    await document.fonts.ready;
  }

  const [{ default: html2canvas }, { jsPDF }] = await Promise.all([
    import('html2canvas'),
    import('jspdf'),
  ]);
  const frontImage = await captureCard(frontCard, html2canvas);
  const backImage = await captureCard(backCard, html2canvas);
  const pageWidth = 54;
  if (!frontCard.offsetWidth || !frontCard.offsetHeight || !backCard.offsetWidth || !backCard.offsetHeight) {
    throw new Error('Employee ID card dimensions are unavailable.');
  }
  const pageHeight = frontCard.offsetHeight / frontCard.offsetWidth * pageWidth;
  const backPageHeight = backCard.offsetHeight / backCard.offsetWidth * pageWidth;
  const pdf = new jsPDF({
    orientation: 'portrait',
    unit: 'mm',
    format: [pageWidth, pageHeight],
  });

  pdf.addImage(frontImage, 'PNG', 0, 0, pageWidth, pageHeight);
  pdf.addPage([pageWidth, backPageHeight], 'portrait');
  pdf.addImage(backImage, 'PNG', 0, 0, pageWidth, backPageHeight);
  pdf.save(fileName);
}
