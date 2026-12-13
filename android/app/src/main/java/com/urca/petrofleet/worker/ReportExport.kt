package com.urca.petrofleet.worker

import android.graphics.Paint
import android.graphics.Typeface
import android.graphics.pdf.PdfDocument
import android.text.Layout
import android.text.StaticLayout
import android.text.TextDirectionHeuristics
import android.text.TextPaint
import java.io.ByteArrayOutputStream
import java.util.zip.ZipEntry
import java.util.zip.ZipOutputStream

data class ReportTable(
    val title: String,
    val summary: List<Pair<String, String>>,
    val headers: List<String>,
    val rows: List<List<String>>
)

object ReportExport {
    fun toXlsx(table: ReportTable): ByteArray {
        val xmlRows = mutableListOf<List<String>>()
        xmlRows += listOf(table.title)
        table.summary.forEach { (label, value) -> xmlRows += listOf(label, value) }
        xmlRows += emptyList<String>()
        xmlRows += table.headers
        xmlRows += table.rows

        val sheetRows = xmlRows.mapIndexed { rowIndex, values ->
            val cells = values.mapIndexed { columnIndex, value ->
                val reference = "${columnName(columnIndex + 1)}${rowIndex + 1}"
                """<c r="$reference" t="inlineStr"><is><t xml:space="preserve">${escapeXml(value)}</t></is></c>"""
            }.joinToString("")
            """<row r="${rowIndex + 1}">$cells</row>"""
        }.joinToString("")

        return ByteArrayOutputStream().use { output ->
            ZipOutputStream(output, Charsets.UTF_8).use { zip ->
                zip.addText(
                    "[Content_Types].xml",
                    """<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>"""
                )
                zip.addText(
                    "_rels/.rels",
                    """<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>"""
                )
                zip.addText(
                    "xl/workbook.xml",
                    """<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="التقرير" sheetId="1" r:id="rId1"/></sheets></workbook>"""
                )
                zip.addText(
                    "xl/_rels/workbook.xml.rels",
                    """<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>"""
                )
                zip.addText(
                    "xl/worksheets/sheet1.xml",
                    """<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>$sheetRows</sheetData></worksheet>"""
                )
            }
            output.toByteArray()
        }
    }

    fun toPdf(table: ReportTable): ByteArray {
        val document = PdfDocument()
        val output = ByteArrayOutputStream()
        val pageWidth = 595
        val pageHeight = 842
        val margin = 40
        val contentWidth = pageWidth - margin * 2
        var pageNumber = 0
        var page: PdfDocument.Page? = null
        var y = margin

        fun startPage() {
            pageNumber++
            page = document.startPage(
                PdfDocument.PageInfo.Builder(pageWidth, pageHeight, pageNumber).create()
            )
            y = margin
        }

        fun drawParagraph(text: String, size: Float, bold: Boolean, spacing: Int) {
            val paint = TextPaint(Paint.ANTI_ALIAS_FLAG).apply {
                color = android.graphics.Color.rgb(17, 24, 39)
                textSize = size
                typeface = if (bold) Typeface.create("sans-serif", Typeface.BOLD) else Typeface.create("sans-serif", Typeface.NORMAL)
            }
            val layout = StaticLayout.Builder.obtain(text, 0, text.length, paint, contentWidth)
                .setAlignment(Layout.Alignment.ALIGN_NORMAL)
                .setTextDirection(TextDirectionHeuristics.RTL)
                .setIncludePad(false)
                .build()

            if (page == null || y + layout.height > pageHeight - margin) {
                page?.let(document::finishPage)
                startPage()
            }
            page?.canvas?.let { canvas ->
                canvas.save()
                canvas.translate(margin.toFloat(), y.toFloat())
                layout.draw(canvas)
                canvas.restore()
            }
            y += layout.height + spacing
        }

        try {
            startPage()
            drawParagraph(table.title, 22f, true, 20)
            table.summary.forEach { (label, value) ->
                drawParagraph("$label: $value", 15f, false, 8)
            }
            drawParagraph(" ", 8f, false, 8)
            if (table.headers.isNotEmpty()) {
                drawParagraph(table.headers.joinToString("  |  "), 15f, true, 10)
            }
            table.rows.forEach { row ->
                drawParagraph(row.joinToString("  |  "), 13f, false, 8)
            }
            page?.let(document::finishPage)
            document.writeTo(output)
            return output.toByteArray()
        } finally {
            document.close()
            output.close()
        }
    }

    private fun ZipOutputStream.addText(path: String, content: String) {
        putNextEntry(ZipEntry(path))
        write(content.toByteArray(Charsets.UTF_8))
        closeEntry()
    }

    private fun columnName(number: Int): String {
        var value = number
        val name = StringBuilder()
        while (value > 0) {
            val remainder = (value - 1) % 26
            name.insert(0, ('A'.code + remainder).toChar())
            value = (value - 1) / 26
        }
        return name.toString()
    }

    private fun escapeXml(value: String): String =
        value.replace("&", "&amp;")
            .replace("<", "&lt;")
            .replace(">", "&gt;")
            .replace("\"", "&quot;")
            .replace("'", "&apos;")
}
