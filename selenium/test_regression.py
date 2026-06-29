import datetime
from selenium.webdriver.common.by import By
from .base_test import BaseSeleniumTest

class TestFlightEngineRegression(BaseSeleniumTest):

    # ==========================================
    # Helper booking flow
    # ==========================================
    def _create_booking_to_payment_stage(self):
        self.driver.get(self.BASE_URL + "/flights/search")
        self.select_dropdown_by_id("origin", "CGK")
        self.select_dropdown_by_id("destination", "DPS")
        tomorrow = (datetime.date.today() + datetime.timedelta(days=1)).strftime("%Y-%m-%d")
        date_input = self.get_element_by_id("departure_date")
        self.driver.execute_script(f"arguments[0].value = '{tomorrow}';", date_input)
        self.driver.execute_script("arguments[0].dispatchEvent(new Event('change'))", date_input)
        self.select_dropdown_by_id("passenger_count", 1)
        self.select_dropdown_by_id("seat_class", "economy")
        self.click_element_by_id("search-btn")
        
        first_detail_btn = self.wait.until(
            lambda d: d.find_element(By.CSS_SELECTOR, "a[id^='select-flight-']")
        )
        first_detail_btn.click()
        self.click_element_by_id("select-class-economy")
        
        self.fill_input_by_id("booking_email", "pax@example.com")
        self.fill_input_by_id("passenger_names_0", "Agus Salim")
        self.fill_input_by_id("passenger_niks_0", "1234567890123456")
        self.fill_input_by_id("passenger_dobs_0", "1990-01-01")
        self.fill_input_by_id("passenger_phones_0", "08123456789")
        self.click_element_by_id("submit-passenger-btn")

    def _create_paid_booking(self):
        self._create_booking_to_payment_stage()
        self.click_element_by_id("credit_card")
        self.click_element_by_id("confirm-payment-btn")

    # ==========================================
    # 1. Flight Search
    # ==========================================
    def test_TC_SEARCH_01_POS(self):
        self.driver.get(self.BASE_URL + "/flights/search")
        self.select_dropdown_by_id("origin", "CGK")
        self.select_dropdown_by_id("destination", "DPS")
        tomorrow = (datetime.date.today() + datetime.timedelta(days=1)).strftime("%Y-%m-%d")
        date_input = self.get_element_by_id("departure_date")
        self.driver.execute_script(f"arguments[0].value = '{tomorrow}';", date_input)
        self.driver.execute_script("arguments[0].dispatchEvent(new Event('change'))", date_input)
        self.select_dropdown_by_id("passenger_count", 1)
        self.select_dropdown_by_id("seat_class", "economy")
        self.click_element_by_id("search-btn")
        
        self.assertTrue("results" in self.driver.current_url)
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("CGK" in body_text)
        self.assertTrue("DPS" in body_text)

    def test_TC_SEARCH_01_NEG(self):
        self.driver.get(self.BASE_URL + "/flights/search")
        self.select_dropdown_by_id("origin", "CGK")
        self.select_dropdown_by_id("destination", "CGK")  # Same origin & dest
        tomorrow = (datetime.date.today() + datetime.timedelta(days=1)).strftime("%Y-%m-%d")
        date_input = self.get_element_by_id("departure_date")
        self.driver.execute_script(f"arguments[0].value = '{tomorrow}';", date_input)
        self.driver.execute_script("arguments[0].dispatchEvent(new Event('change'))", date_input)
        self.select_dropdown_by_id("passenger_count", 1)
        self.select_dropdown_by_id("seat_class", "economy")
        self.click_element_by_id("search-btn")
        
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("different" in body_text.lower() or "same" in body_text.lower() or self.driver.current_url.endswith("/search"))

    # ==========================================
    # 2. Detail Penerbangan
    # ==========================================
    def test_TC_DETAIL_02_POS(self):
        self.driver.get(self.BASE_URL + "/flights/search")
        self.select_dropdown_by_id("origin", "CGK")
        self.select_dropdown_by_id("destination", "DPS")
        tomorrow = (datetime.date.today() + datetime.timedelta(days=1)).strftime("%Y-%m-%d")
        date_input = self.get_element_by_id("departure_date")
        self.driver.execute_script(f"arguments[0].value = '{tomorrow}';", date_input)
        self.driver.execute_script("arguments[0].dispatchEvent(new Event('change'))", date_input)
        self.select_dropdown_by_id("passenger_count", 1)
        self.select_dropdown_by_id("seat_class", "economy")
        self.click_element_by_id("search-btn")
        
        first_detail_btn = self.wait.until(
            lambda d: d.find_element(By.CSS_SELECTOR, "a[id^='select-flight-']")
        )
        first_detail_btn.click()
        
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("Flight Schedule Details" in body_text or "Detail" in body_text)

    def test_TC_DETAIL_02_NEG(self):
        self.driver.get(self.BASE_URL + "/flights/999999")
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("404" in body_text or "Not Found" in body_text or "error" in body_text.lower())

    # ==========================================
    # 3. Data Penumpang
    # ==========================================
    def test_TC_PASSENGER_03_POS(self):
        self.driver.get(self.BASE_URL + "/flights/search")
        self.select_dropdown_by_id("origin", "CGK")
        self.select_dropdown_by_id("destination", "DPS")
        tomorrow = (datetime.date.today() + datetime.timedelta(days=1)).strftime("%Y-%m-%d")
        date_input = self.get_element_by_id("departure_date")
        self.driver.execute_script(f"arguments[0].value = '{tomorrow}';", date_input)
        self.driver.execute_script("arguments[0].dispatchEvent(new Event('change'))", date_input)
        self.select_dropdown_by_id("passenger_count", 1)
        self.select_dropdown_by_id("seat_class", "economy")
        self.click_element_by_id("search-btn")
        
        first_detail_btn = self.wait.until(
            lambda d: d.find_element(By.CSS_SELECTOR, "a[id^='select-flight-']")
        )
        first_detail_btn.click()
        self.click_element_by_id("select-class-economy")
        
        self.fill_input_by_id("booking_email", "pax@example.com")
        self.fill_input_by_id("passenger_names_0", "Agus Salim")
        self.fill_input_by_id("passenger_niks_0", "1234567890123456")
        self.fill_input_by_id("passenger_dobs_0", "1990-01-01")
        self.fill_input_by_id("passenger_phones_0", "08123456789")
        self.click_element_by_id("submit-passenger-btn")
        
        self.assertTrue("payment" in self.driver.current_url)

    def test_TC_PASSENGER_03_NEG(self):
        self.driver.get(self.BASE_URL + "/flights/search")
        self.select_dropdown_by_id("origin", "CGK")
        self.select_dropdown_by_id("destination", "DPS")
        tomorrow = (datetime.date.today() + datetime.timedelta(days=1)).strftime("%Y-%m-%d")
        date_input = self.get_element_by_id("departure_date")
        self.driver.execute_script(f"arguments[0].value = '{tomorrow}';", date_input)
        self.driver.execute_script("arguments[0].dispatchEvent(new Event('change'))", date_input)
        self.select_dropdown_by_id("passenger_count", 1)
        self.select_dropdown_by_id("seat_class", "economy")
        self.click_element_by_id("search-btn")
        
        first_detail_btn = self.wait.until(
            lambda d: d.find_element(By.CSS_SELECTOR, "a[id^='select-flight-']")
        )
        first_detail_btn.click()
        self.click_element_by_id("select-class-economy")
        
        self.fill_input_by_id("booking_email", "pax@example.com")
        self.fill_input_by_id("passenger_names_0", "Agus Salim")
        self.fill_input_by_id("passenger_niks_0", "123")  # Invalid too short NIK
        
        self.click_element_by_id("submit-passenger-btn")
        
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("16" in body_text or "digit" in body_text or "required" in body_text.lower() or "payment" not in self.driver.current_url)

    # ==========================================
    # 4. Payment
    # ==========================================
    def test_TC_PAYMENT_04_POS(self):
        self._create_booking_to_payment_stage()
        self.click_element_by_id("credit_card")
        self.click_element_by_id("confirm-payment-btn")
        
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("successful" in body_text.lower() or "confirmed" in body_text.lower() or "berhasil" in body_text.lower())

    def test_TC_PAYMENT_04_NEG(self):
        self._create_booking_to_payment_stage()
        # Uncheck method selection
        self.driver.execute_script("document.querySelectorAll('input[name=\"payment_method\"]').forEach(el => el.checked = false);")
        self.click_element_by_id("confirm-payment-btn")
        
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("required" in body_text.lower() or "metode" in body_text.lower() or "pembayaran" in body_text.lower() or "choose" in body_text.lower())

    # ==========================================
    # 5. Konfirmasi Booking
    # ==========================================
    def test_TC_BOOKING_05_POS(self):
        self._create_paid_booking()
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("Booking Summary" in body_text or "Ringkasan" in body_text)
        self.assertTrue("pax@example.com" in body_text or "Agus Salim" in body_text)

    def test_TC_BOOKING_05_NEG(self):
        self.driver.get(self.BASE_URL + "/bookings/999999/success")
        self.assertTrue("search" in self.driver.current_url or "404" in self.driver.page_source or "Not Found" in self.driver.page_source)

    # ==========================================
    # 6. Reschedule Jadwal
    # ==========================================
    def test_TC_RESCHEDULE_06_POS(self):
        self._create_paid_booking()
        self.click_element_by_id("reschedule-btn")
        
        first_radio = self.wait.until(
            lambda d: d.find_element(By.CSS_SELECTOR, "input[id^='schedule-']")
        )
        first_radio.click()
        self.click_element_by_id("confirm-reschedule-btn")
        
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("reschedule" in body_text.lower() or "berhasil" in body_text.lower())

    def test_TC_RESCHEDULE_06_NEG(self):
        self.driver.get(self.BASE_URL + "/bookings/999999/reschedule")
        self.assertTrue("search" in self.driver.current_url or "404" in self.driver.page_source or "not found" in self.driver.page_source.lower())

    # ==========================================
    # 7. Update Data Booking
    # ==========================================
    def test_TC_BOOKING_UPDATE_07_POS(self):
        self._create_paid_booking()
        original_flight = self.driver.find_element(By.XPATH, "//p[contains(text(), 'GA-') or contains(text(), 'ID-') or contains(text(), 'QZ-') or contains(text(), 'JT-') or contains(text(), 'QG-')]").text
        
        self.click_element_by_id("reschedule-btn")
        first_radio = self.wait.until(
            lambda d: d.find_element(By.CSS_SELECTOR, "input[id^='schedule-']")
        )
        first_radio.click()
        self.click_element_by_id("confirm-reschedule-btn")
        
        new_flight = self.driver.find_element(By.XPATH, "//p[contains(text(), 'GA-') or contains(text(), 'ID-') or contains(text(), 'QZ-') or contains(text(), 'JT-') or contains(text(), 'QG-')]").text
        self.assertNotEqual(original_flight, new_flight)

    def test_TC_BOOKING_UPDATE_07_NEG(self):
        self._create_paid_booking()
        original_flight = self.driver.find_element(By.XPATH, "//p[contains(text(), 'GA-') or contains(text(), 'ID-') or contains(text(), 'QZ-') or contains(text(), 'JT-') or contains(text(), 'QG-')]").text
        
        self.click_element_by_id("reschedule-btn")
        self.click_element_by_id("reschedule-back-btn")
        
        current_flight = self.driver.find_element(By.XPATH, "//p[contains(text(), 'GA-') or contains(text(), 'ID-') or contains(text(), 'QZ-') or contains(text(), 'JT-') or contains(text(), 'QG-')]").text
        self.assertEqual(original_flight, current_flight)

    # ==========================================
    # 8. Update E-Ticket
    # ==========================================
    def test_TC_ETICKET_08_POS(self):
        self._create_paid_booking()
        self.click_element_by_id("reschedule-btn")
        first_radio = self.wait.until(
            lambda d: d.find_element(By.CSS_SELECTOR, "input[id^='schedule-']")
        )
        first_radio.click()
        self.click_element_by_id("confirm-reschedule-btn")
        
        download_link = self.wait.until(
            lambda d: d.find_element(By.PARTIAL_LINK_TEXT, "E-Ticket")
        )
        href = download_link.get_attribute("href")
        self.assertIsNotNone(href)
        
        self.driver.get(href)
        self.assertTrue("download-eticket" in self.driver.current_url)

    def test_TC_ETICKET_08_NEG(self):
        self.driver.get(self.BASE_URL + "/bookings/999999/download-eticket")
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("403" in body_text or "404" in body_text or "not paid" in body_text.lower() or "unauthorized" in body_text.lower())

    # ==========================================
    # 9. Riwayat Booking
    # ==========================================
    def test_TC_HISTORY_09_POS(self):
        self._create_paid_booking()
        success_url = self.driver.current_url
        
        self.driver.get(success_url)
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("Booking Summary" in body_text or "Confirmed" in body_text or "Ringkasan" in body_text)

    def test_TC_HISTORY_09_NEG(self):
        self.driver.get(self.BASE_URL + "/bookings/999999/success")
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("404" in body_text or "Not Found" in body_text or "search" in self.driver.current_url)

    # ==========================================
    # 10. Konsistensi Data Booking
    # ==========================================
    def test_TC_DB_10_POS(self):
        self._create_paid_booking()
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertTrue("Agus Salim" in body_text)
        self.assertTrue("1234567890123456" in body_text)
        self.assertTrue("Economy" in body_text)

    def test_TC_DB_10_NEG(self):
        self.driver.get(self.BASE_URL + "/bookings/999999/success")
        body_text = self.driver.find_element(By.TAG_NAME, "body").text
        self.assertFalse("Agus Salim" in body_text)
