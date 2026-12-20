type Cell = string | number | null;
const xml = (value: Cell) =>
  String(value ?? "").replace(
    /[<>&"']/g,
    (ch) => ({ "<": "&lt;", ">": "&gt;", "&": "&amp;", '"': "&quot;", "'": "&apos;" })[ch]!,
  );
const declaration = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
const ns = "http://schemas.openxmlformats.org";
const spreadsheet = `${ns}/spreadsheetml/2006/main`;
const officeRel = `${ns}/officeDocument/2006/relationships`;
const packageRel = `${ns}/package/2006/relationships`;
const encoder = new TextEncoder();

// Store the five workbook parts as uncompressed ZIP entries.
function zip(parts: Record<string, string>) {
  const bytes: number[] = [];
  const directory: number[] = [];
  const number = (target: number[], value: number, count: number) => {
    for (let i = 0; i < count; i++) target.push((value >>> (8 * i)) & 255);
  };
  const u16 = (t: number[], v: number) => number(t, v, 2);
  const u32 = (t: number[], v: number) => number(t, v, 4);
  for (const [path, content] of Object.entries(parts)) {
    const name = encoder.encode(path),
      data = encoder.encode(declaration + content),
      offset = bytes.length;
    let crc = 0xffffffff;
    for (const octet of data) {
      crc ^= octet;
      for (let i = 0; i < 8; i++) crc = (crc >>> 1) ^ (crc & 1 ? 0xedb88320 : 0);
    }
    const common: number[] = [];
    u16(common, 20);
    u16(common, 0);
    u16(common, 0);
    u16(common, 0);
    u16(common, 33);
    u32(common, crc ^ 0xffffffff);
    u32(common, data.length);
    u32(common, data.length);
    u16(common, name.length);
    u16(common, 0);
    u32(bytes, 0x04034b50);
    bytes.push(...common, ...name);
    for (const octet of data) bytes.push(octet);
    u32(directory, 0x02014b50);
    u16(directory, 20);
    directory.push(...common);
    u16(directory, 0);
    u16(directory, 0);
    u16(directory, 0);
    u32(directory, 0);
    u32(directory, offset);
    directory.push(...name);
  }
  const offset = bytes.length,
    length = Object.keys(parts).length;
  bytes.push(...directory);
  u32(bytes, 0x06054b50);
  u16(bytes, 0);
  u16(bytes, 0);
  u16(bytes, length);
  u16(bytes, length);
  u32(bytes, directory.length);
  u32(bytes, offset);
  u16(bytes, 0);
  return Uint8Array.from(bytes);
}

export function workbook(rows: Cell[][]) {
  const data = rows
    .map(
      (row, i) =>
        `<row r="${i + 1}">${row
          .map((cell, j) => {
            const ref = `${String.fromCharCode(65 + j)}${i + 1}`;
            return cell === null
              ? `<c r="${ref}"/>`
              : typeof cell === "number"
                ? `<c r="${ref}"><v>${cell}</v></c>`
                : `<c r="${ref}" t="inlineStr"><is><t xml:space="preserve">${xml(cell)}</t></is></c>`;
          })
          .join("")}</row>`,
    )
    .join("");
  return new Blob(
    [
      zip({
        "[Content_Types].xml": `<Types xmlns="${ns}/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>`,
        "_rels/.rels": `<Relationships xmlns="${packageRel}"><Relationship Id="rId1" Type="${officeRel}/officeDocument" Target="xl/workbook.xml"/></Relationships>`,
        "xl/workbook.xml": `<workbook xmlns="${spreadsheet}" xmlns:r="${officeRel}"><sheets><sheet name="Education report" sheetId="1" r:id="rId1"/></sheets></workbook>`,
        "xl/_rels/workbook.xml.rels": `<Relationships xmlns="${packageRel}"><Relationship Id="rId1" Type="${officeRel}/worksheet" Target="worksheets/sheet1.xml"/></Relationships>`,
        "xl/worksheets/sheet1.xml": `<worksheet xmlns="${spreadsheet}"><sheetData>${data}</sheetData></worksheet>`,
      }),
    ],
    { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" },
  );
}

export function printReport(title: string, scope: string, rows: Cell[][]) {
  const frame = document.createElement("iframe");
  frame.title = "Printable education report";
  frame.setAttribute("aria-hidden", "true");
  frame.tabIndex = -1;
  frame.style.cssText = "position:fixed;width:0;height:0;border:0;bottom:0";
  frame.onload = () => {
    const win = frame.contentWindow;
    if (!win) {
      frame.remove();
      return;
    }
    win.addEventListener("afterprint", () => frame.remove(), { once: true });
    win.focus();
    win.print();
  };
  frame.srcdoc = `<!doctype html><html lang="en"><meta charset="utf-8"><title>${xml(title)}</title><style>@page{size:landscape;margin:10mm}body{font:12px system-ui;color:#102a43}h1{font-size:22px}p{color:#415870}table{border-collapse:collapse;width:100%}thead{display:table-header-group}td,th{padding:7px;border-bottom:1px solid #cbd5e1;text-align:left}tr{break-inside:avoid}</style><h1>${xml(title)}</h1><p>${xml(scope)}</p><p>Not reported indicates missing data; 0 indicates a reported zero.</p><table><thead><tr>${rows[0].map((v) => `<th>${xml(v)}</th>`).join("")}</tr></thead><tbody>${rows
    .slice(1)
    .map((row) => `<tr>${row.map((v) => `<td>${xml(v ?? "Not reported")}</td>`).join("")}</tr>`)
    .join("")}</tbody></table></html>`;
  document.body.append(frame);
}
