import { afterEach, expect, test, vi } from "vitest";

const alertUser = vi.fn(async () => {});
vi.mock("../../js/ui-helpers", () => ({ alertUser }));

const { bindCopyButtons } = await import("../../js/lib/copy");

afterEach(() => {
  vi.unstubAllGlobals();
  alertUser.mockClear();
});

function fakeButton(copy: string) {
  const target = new EventTarget();
  return Object.assign(target, { dataset: { copy } });
}

test("copies each button's data-copy text and confirms with a toast", async () => {
  const writeText = vi.fn(async () => {});
  vi.stubGlobal("navigator", { clipboard: { writeText } });
  const code = fakeButton("x7Kq2");
  const link = fakeButton("https://interclip.app/x7Kq2");
  const root = { querySelectorAll: vi.fn(() => [code, link]) };

  bindCopyButtons(root as unknown as ParentNode);
  expect(root.querySelectorAll).toHaveBeenCalledWith("button[data-copy]");

  link.dispatchEvent(new Event("click"));
  await vi.waitFor(() => expect(alertUser).toHaveBeenCalledOnce());
  expect(writeText).toHaveBeenCalledWith("https://interclip.app/x7Kq2");
  expect(alertUser).toHaveBeenCalledWith({
    toast: true,
    icon: "success",
    title: "Copied to clipboard",
  });
});

test("shows an error toast when the clipboard refuses the text", async () => {
  vi.stubGlobal("navigator", {
    clipboard: {
      writeText: vi.fn(async () => {
        throw new DOMException("Write permission denied.", "NotAllowedError");
      }),
    },
  });
  const button = fakeButton("x7Kq2");
  bindCopyButtons({
    querySelectorAll: () => [button],
  } as unknown as ParentNode);

  button.dispatchEvent(new Event("click"));
  await vi.waitFor(() => expect(alertUser).toHaveBeenCalledOnce());
  expect(alertUser).toHaveBeenCalledWith({
    toast: true,
    icon: "error",
    title: "Couldn't copy to clipboard",
  });
});
