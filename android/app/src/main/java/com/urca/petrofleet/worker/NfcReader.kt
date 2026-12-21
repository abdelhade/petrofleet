package com.urca.petrofleet.worker

import android.nfc.NdefMessage
import android.nfc.NfcAdapter
import android.nfc.Tag
import android.nfc.tech.Ndef
import java.nio.charset.Charset

/**
 * NfcReader
 *
 * يتولى كل منطق NFC:
 *   - تفعيل/تعطيل ReaderMode
 *   - استخلاص النص من NDEF records
 *   - تحويل Tag ID الخام إلى HEX string كـ fallback
 *
 * الاستخدام: أنشئ instance في Activity، ومرر [onTagRead] callback.
 */
class NfcReader(
    private val adapter: NfcAdapter?,
    private val onTagRead: (String) -> Unit
) : NfcAdapter.ReaderCallback {

    companion object {
        private val READER_FLAGS =
            NfcAdapter.FLAG_READER_NFC_A or
            NfcAdapter.FLAG_READER_NFC_B or
            NfcAdapter.FLAG_READER_NFC_F or
            NfcAdapter.FLAG_READER_NFC_V
    }

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    fun enable(activity: android.app.Activity) {
        val a = adapter ?: return
        if (!a.isEnabled) return
        runCatching { a.enableReaderMode(activity, this, READER_FLAGS, null) }
    }

    fun disable(activity: android.app.Activity) {
        val a = adapter ?: return
        runCatching { a.disableReaderMode(activity) }
    }

    // -------------------------------------------------------------------------
    // Status helpers
    // -------------------------------------------------------------------------

    /** رسالة حالة NFC للعرض في الواجهة */
    fun statusMessage(): String = when {
        adapter == null    -> "هذا الجهاز لا يحتوي على شريحة NFC — استخدم QR أو الإدخال اليدوي"
        !adapter.isEnabled -> "ميزة NFC مغلقة في إعدادات الهاتف — فعّلها أو أدخل الكود يدوياً"
        else               -> "قارئ NFC نشط — قرّب كارت السيارة من ظهر الهاتف الآن"
    }

    // -------------------------------------------------------------------------
    // NfcAdapter.ReaderCallback
    // -------------------------------------------------------------------------

    override fun onTagDiscovered(tag: Tag?) {
        tag ?: return
        val uid = extractNdefText(tag) ?: tag.id.joinToString("") { "%02X".format(it) }
        onTagRead(uid)
    }

    // -------------------------------------------------------------------------
    // NDEF text extraction
    // -------------------------------------------------------------------------

    private fun extractNdefText(tag: Tag): String? {
        val ndef = Ndef.get(tag) ?: return null
        return runCatching {
            ndef.connect()
            val message: NdefMessage? = ndef.ndefMessage
            ndef.close()
            val record = message?.records?.firstOrNull() ?: return null
            val payload = record.payload
            if (payload.isEmpty()) return null
            val encoding = if ((payload[0].toInt() and 128) == 0) Charsets.UTF_8
                           else Charset.forName("UTF-16")
            val langLen = payload[0].toInt() and 63
            if (payload.size <= langLen + 1) return null
            String(payload, langLen + 1, payload.size - langLen - 1, encoding).trim()
        }.getOrNull()
    }
}
