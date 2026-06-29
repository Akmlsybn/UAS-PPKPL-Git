import os
import unittest
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

class BaseSeleniumTest(unittest.TestCase):
    BASE_URL = "http://127.0.0.1:8000"

    def setUp(self):
        chrome_options = Options()
        if os.environ.get("HEADLESS", "true").lower() != "false":
            chrome_options.add_argument("--headless=new")
        chrome_options.add_argument("--no-sandbox")
        chrome_options.add_argument("--disable-dev-shm-usage")
        chrome_options.add_argument("--window-size=1920,1080")
        
        self.driver = webdriver.Chrome(options=chrome_options)
        self.driver.implicitly_wait(5)
        self.wait = WebDriverWait(self.driver, 10)

    def tearDown(self):
        if self.driver:
            self.driver.quit()

    def get_element_by_id(self, element_id):
        return self.wait.until(EC.presence_of_element_located((By.ID, element_id)))

    def click_element_by_id(self, element_id):
        element = self.wait.until(EC.element_to_be_clickable((By.ID, element_id)))
        element.click()

    def fill_input_by_id(self, element_id, value):
        element = self.get_element_by_id(element_id)
        element.clear()
        element.send_keys(value)

    def select_dropdown_by_id(self, element_id, value):
        from selenium.webdriver.support.ui import Select
        element = self.get_element_by_id(element_id)
        select = Select(element)
        select.select_by_value(str(value))
