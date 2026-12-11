import { expect, test } from "vitest";
import {
  describeUploadFailure,
  skippedFilesNote,
} from "../../js/lib/uploadMessages";

test("says where a dropped connection stopped", () => {
  expect(describeUploadFailure("Network Error", 64)).toBe(
    "The connection dropped at 64%. The file is still selected.",
  );
  expect(describeUploadFailure("Network error while uploading", 3)).toBe(
    "The connection dropped at 3%. The file is still selected.",
  );
});

test("turns server messages into a sentence", () => {
  expect(describeUploadFailure("file uploads are unavailable", 0)).toBe(
    "File uploads are unavailable. The file is still selected.",
  );
  expect(describeUploadFailure("Upload failed with HTTP 500.", 10)).toBe(
    "Upload failed with HTTP 500. The file is still selected.",
  );
});

test("explains files left out of a multi-file drop", () => {
  expect(skippedFilesNote(0)).toBe("");
  expect(skippedFilesNote(1)).toBe(
    "One file per clip, so 1 other file was left out.",
  );
  expect(skippedFilesNote(2)).toBe(
    "One file per clip, so 2 other files were left out.",
  );
});
