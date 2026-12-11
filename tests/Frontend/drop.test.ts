import { expect, test } from "vitest";
import { dragKind, droppedLink } from "../../js/lib/drop";

const both = { files: true, links: true };

test("files win over links, as a dragged file can also carry a URL", () => {
  expect(dragKind(["Files"], both)).toBe("file");
  expect(dragKind(["text/uri-list", "Files"], both)).toBe("file");
  expect(dragKind(["text/uri-list", "text/plain"], both)).toBe("link");
});

test("ignores drags the page cannot take", () => {
  expect(dragKind(["text/plain"], both)).toBeNull();
  expect(dragKind([], both)).toBeNull();
  expect(dragKind(["Files"], { files: false, links: true })).toBeNull();
  expect(dragKind(["text/uri-list"], { files: true, links: false })).toBeNull();
});

test("reads the first link from a URI list", () => {
  const list = (value: string) => (type: string) =>
    type === "text/uri-list" ? value : "";
  expect(droppedLink(list("https://example.com/a\r\n"))).toBe(
    "https://example.com/a",
  );
  expect(
    droppedLink(
      list("# from a browser\r\nhttps://a.example\r\nhttps://b.example"),
    ),
  ).toBe("https://a.example");
  expect(droppedLink(list(""))).toBeNull();
  expect(droppedLink(list("# only a comment"))).toBeNull();
});
