// Uploads a student's story video straight to Bunny Stream in small resumable pieces (tus), so a dropped
// connection only loses the last piece. Loaded only on the "Share your story" page.
import * as tus from 'tus-js-client';

window.zirakStoryUpload = (file, creds, hooks) => {
    const upload = new tus.Upload(file, {
        endpoint: creds.endpoint,
        headers: creds.headers,
        metadata: { filetype: file.type, title: creds.title },
        chunkSize: 5 * 1024 * 1024,
        retryDelays: [0, 3000, 5000, 10000, 20000, 60000, 60000],
        onProgress: (sent, total) => hooks.progress(Math.round((sent / total) * 100)),
        onSuccess: () => hooks.done(creds.headers.VideoId),
        onError: () => hooks.failed(),
    });
    upload.start();

    return upload;
};
