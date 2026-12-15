const STILL_SELECTED = "The file is still selected.";

const asSentence = (message: string) => {
  const trimmed = message.trim().replace(/\.+$/, "");
  return trimmed.charAt(0).toUpperCase() + trimmed.slice(1) + ".";
};

/** The message shown in the "Upload failed" dialog. */
export const describeUploadFailure = (error: string, percent: number) =>
  /^network error/i.test(error)
    ? `The connection dropped at ${percent}%. ${STILL_SELECTED}`
    : `${asSentence(error)} ${STILL_SELECTED}`;

/** Only the first file of a multi-file drop or paste is uploaded. */
export const skippedFilesNote = (skipped: number) =>
  skipped === 0
    ? ""
    : `One file per clip, so ${skipped} other ${skipped === 1 ? "file was" : "files were"} left out.`;
